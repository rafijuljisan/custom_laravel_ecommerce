<?php
namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Illuminate\Support\Str;

#[Layout('components.layouts.admin')]
class ProductForm extends Component
{
    use WithFileUploads;

    public ?Product $product = null;
    public $isEditMode = false;

    // Core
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

    // Tags & Attributes
    public string $tag_input = '';
    public array $selected_tags = [];
    public string $attr_key = '';
    public string $attr_value = '';
    public array $pending_attributes = [];

    // Variants
    public string $v_sku = '';
    public string $v_attr_name = '';
    public string $v_attr_value = '';
    public $v_price_adj = 0;
    public $v_stock = 0;
    public array $pending_variants = []; // Holds variants if creating a new product

    public function mount(?Product $product = null)
    {
        if ($product && $product->exists) {
            $this->product = $product;
            $this->isEditMode = true;
            $this->name = $product->name;
            $this->slug = $product->slug;
            $this->category_id = $product->category_id;
            $this->base_price = $product->base_price;
            $this->discount_price = $product->discount_price;
            $this->short_description = $product->short_description ?? '';
            $this->description = $product->description ?? '';
            $this->is_active = $product->is_active;
            $this->is_featured = $product->is_featured;

            $this->selected_tags = $product->tags->pluck('name')->toArray();
            foreach ($product->attributes as $attr) {
                $this->pending_attributes[] = ['key' => $attr->attribute_key, 'value' => $attr->attribute_value];
            }
        } else {
            $this->product = new Product();
        }
    }

    public function updatedName($value) { $this->slug = Str::slug($value); }

    // --- Tag Methods ---
    public function addTag() {
        $name = trim($this->tag_input);
        if ($name && !in_array($name, $this->selected_tags)) {
            $this->selected_tags[] = $name;
        }
        $this->tag_input = '';
    }
    public function removeTag($index) { unset($this->selected_tags[$index]); $this->selected_tags = array_values($this->selected_tags); }
    public function updatedTagInput($value) {
        if (str_ends_with($value, ',')) { $this->tag_input = rtrim($value, ','); $this->addTag(); }
    }

    // --- Attribute Methods ---
    public function addAttribute() {
        $this->validateOnly('attr_key', ['attr_key' => 'required|string']);
        $this->validateOnly('attr_value', ['attr_value' => 'required|string']);
        $this->pending_attributes[] = ['key' => trim($this->attr_key), 'value' => trim($this->attr_value)];
        $this->reset(['attr_key', 'attr_value']);
    }
    public function removeAttribute($index) { unset($this->pending_attributes[$index]); $this->pending_attributes = array_values($this->pending_attributes); }

    // --- Variant Methods ---
    public function addVariant() {
        $this->validate([
            'v_sku' => 'required|string',
            'v_attr_name' => 'required|string',
            'v_attr_value' => 'required|string',
            'v_price_adj' => 'required|numeric',
            'v_stock' => 'required|integer|min:0',
        ]);

        $variantData = [
            'sku' => strtoupper($this->v_sku),
            'attribute_name' => $this->v_attr_name,
            'attribute_value' => $this->v_attr_value,
            'price_adjustment' => $this->v_price_adj,
            'stock_quantity' => $this->v_stock,
        ];

        if ($this->isEditMode) {
            $this->product->variants()->create($variantData);
            $this->product->refresh(); // Refresh to pull new variants from DB
            session()->flash('variant_success', 'Variant saved instantly.');
        } else {
            $this->pending_variants[] = $variantData;
        }

        $this->reset(['v_sku', 'v_attr_name', 'v_attr_value', 'v_price_adj', 'v_stock']);
    }

    public function removeVariant($indexOrId) {
        if ($this->isEditMode) {
            $this->product->variants()->findOrFail($indexOrId)->delete();
            $this->product->refresh();
        } else {
            unset($this->pending_variants[$indexOrId]);
            $this->pending_variants = array_values($this->pending_variants);
        }
    }

    // --- Core Save ---
    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug,' . ($this->product->id ?? 'NULL'),
            'category_id' => 'required|exists:categories,id',
            'base_price' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:2048',
        ]);

        $this->product->fill([
            'name' => $this->name,
            'slug' => $this->slug,
            'category_id' => $this->category_id,
            'base_price' => $this->base_price,
            'discount_price' => $this->discount_price ?: null,
            'short_description' => $this->short_description,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
        ]);
        $this->product->save();

        if ($this->image) {
            $this->product->addMedia($this->image->getRealPath())
                          ->usingName($this->image->getClientOriginalName())
                          ->toMediaCollection('products', 'public');
        }

        if (!empty($this->selected_tags)) {
            $tagIds = collect($this->selected_tags)->map(fn($t) => Tag::firstOrCreate(['name' => $t], ['slug' => Str::slug($t)])->id);
            $this->product->tags()->sync($tagIds);
        }

        $this->product->attributes()->delete(); // Reset existing
        foreach ($this->pending_attributes as $i => $attr) {
            $this->product->attributes()->create(['attribute_key' => $attr['key'], 'attribute_value' => $attr['value'], 'sort_order' => $i]);
        }

        // Only process pending variants if we just created the product
        if (!$this->isEditMode && count($this->pending_variants) > 0) {
            foreach ($this->pending_variants as $v) {
                $this->product->variants()->create($v);
            }
        }

        session()->flash('success', $this->isEditMode ? 'Product updated!' : 'Product created successfully!');
        return redirect()->route('admin.products');
    }

    public function render()
    {
        return view('livewire.admin.product-form', [
            'categories' => Category::where('is_active', true)->get(),
            'allTags' => Tag::orderBy('name')->pluck('name'),
        ])->title($this->isEditMode ? 'Edit Product' : 'Add New Product');
    }
}
