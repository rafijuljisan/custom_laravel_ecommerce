<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use App\Models\ProductAttribute;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Str;

#[Layout('components.layouts.admin')]
#[Title('Manage Products')]
class Products extends Component
{
    use WithFileUploads;

    // ── Core fields ────────────────────────────────────────────
    public string $name = '';
    public string $slug = '';
    public $category_id = '';
    public $base_price = '';
    public $discount_price = '';
    public string $short_description = '';
    public string $description = '';
    public bool $is_active = true;
    public bool $is_featured = false;
    public $image;

    // ── Tags ──────────────────────────────────────────────────
    public string $tag_input = '';        // current text in the tag field
    public array $selected_tags = [];     // array of tag names chosen

    // ── Attributes ────────────────────────────────────────────
    public string $attr_key = '';
    public string $attr_value = '';
    public array $pending_attributes = []; // [['key'=>..,'value'=>..], ...]

    // ── Computed slug from name ────────────────────────────────
    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    // ── Tag helpers ───────────────────────────────────────────

    /** Add a tag by name (creates tag if not exists) */
    public function addTag(): void
    {
        $name = trim($this->tag_input);
        if ($name && ! in_array($name, $this->selected_tags)) {
            $this->selected_tags[] = $name;
        }
        $this->tag_input = '';
    }

    /** Remove a tag from the pending list */
    public function removeTag(int $index): void
    {
        array_splice($this->selected_tags, $index, 1);
        $this->selected_tags = array_values($this->selected_tags);
    }

    /** Allow pressing Enter in tag input */
    public function updatedTagInput(string $value): void
    {
        if (str_ends_with($value, ',')) {
            $this->tag_input = rtrim($value, ',');
            $this->addTag();
        }
    }

    // ── Attribute helpers ─────────────────────────────────────

    public function addAttribute(): void
    {
        $this->validateOnly('attr_key', ['attr_key' => 'required|string|max:100']);
        $this->validateOnly('attr_value', ['attr_value' => 'required|string|max:255']);

        $this->pending_attributes[] = [
            'key'   => trim($this->attr_key),
            'value' => trim($this->attr_value),
        ];

        $this->attr_key   = '';
        $this->attr_value = '';
    }

    public function removeAttribute(int $index): void
    {
        array_splice($this->pending_attributes, $index, 1);
        $this->pending_attributes = array_values($this->pending_attributes);
    }

    // ── Save product ──────────────────────────────────────────

    public function save(): void
    {
        $this->validate([
            'name'              => 'required|string|max:255',
            'slug'              => 'required|string|max:255|unique:products,slug',
            'category_id'       => 'required|exists:categories,id',
            'base_price'        => 'required|numeric|min:0',
            'discount_price'    => 'nullable|numeric|min:0|lt:base_price',
            'short_description' => 'nullable|string|max:500',
            'description'       => 'nullable|string',
            'image'             => 'nullable|image|max:2048',
        ], [
            'discount_price.lt' => 'Discount price must be less than the base price.',
        ]);

        $product = Product::create([
            'name'              => $this->name,
            'slug'              => $this->slug,
            'category_id'       => $this->category_id,
            'base_price'        => $this->base_price,
            'discount_price'    => $this->discount_price ?: null,
            'short_description' => $this->short_description,
            'description'       => $this->description,
            'is_active'         => $this->is_active,
            'is_featured'       => $this->is_featured,
        ]);

        // Image via Spatie
        if ($this->image) {
            $product->addMedia($this->image->getRealPath())
                    ->usingName($this->image->getClientOriginalName())
                    ->toMediaCollection('products');
        }

        // Tags: find or create each tag and sync
        if (! empty($this->selected_tags)) {
            $tagIds = collect($this->selected_tags)->map(function (string $name) {
                return Tag::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name]
                )->id;
            });
            $product->tags()->sync($tagIds);
        }

        // Attributes
        foreach ($this->pending_attributes as $i => $attr) {
            $product->attributes()->create([
                'attribute_key'   => $attr['key'],
                'attribute_value' => $attr['value'],
                'sort_order'      => $i,
            ]);
        }

        $this->resetForm();
        session()->flash('success', 'Product added successfully!');
    }

    public function delete(int $id): void
    {
        Product::findOrFail($id)->delete();
        session()->flash('success', 'Product deleted!');
    }

    private function resetForm(): void
    {
        $this->reset([
            'name', 'slug', 'category_id', 'base_price', 'discount_price',
            'short_description', 'description', 'image',
            'tag_input', 'selected_tags', 'attr_key', 'attr_value', 'pending_attributes',
        ]);
        $this->is_active   = true;
        $this->is_featured = false;
    }

    public function render()
    {
        return view('livewire.admin.products', [
            'products'   => Product::with(['category', 'tags'])->latest()->get(),
            'categories' => Category::where('is_active', true)->get(),
            'allTags'    => Tag::orderBy('name')->pluck('name'),
        ]);
    }
}
