<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use Livewire\Attributes\Layout;
use Illuminate\Support\Str;

#[Layout('components.layouts.admin')]
class ProductForm extends Component
{
    use WithFileUploads;

    public ?Product $product = null;
    public bool $isEditMode = false;

    // Core
    public string $name             = '';
    public string $slug             = '';
    public $category_id             = '';
    public $base_price              = '';
    public $discount_price          = '';
    public string $short_description = '';
    public string $description      = '';
    public bool $is_active          = true;
    public string $status            = '';
        public bool $is_featured        = false;
    public bool $has_landing_page = false;
    public bool $is_free_shipping   = false;
    public $weight_grams            = ''; // parcel weight per unit, in grams

    // ── Categories (multi) ────────────────────────────────────────────────────
    public array $category_ids = []; // secondary categories, category_id remains primary

    // ── SEO (optional, falls back to name/short_description at render time) ───
    public string $meta_title       = '';
    public string $meta_description = '';
    public string $meta_keywords    = '';

    // ── Stock ──────────────────────────────────────────────────────────────────
    public bool $track_stock        = true;
    public int $stock_quantity      = 0;
    public int $low_stock_threshold = 5;

    // ── FAQs ───────────────────────────────────────────────────────────────────
    public array $pending_faqs = [];   // create mode: [['question'=>..,'answer'=>..]]
    public string $faq_question = '';
    public string $faq_answer   = '';
    public $faq_library_pick    = '';  // selected faq_library id to import
    public bool|int $editing_faq_index = false; // false = adding new, else index into pending_faqs

    // ── Gallery ────────────────────────────────────────────────────────────────
    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile[] */
    public array $new_images = [];          // newly uploaded (not yet persisted)
    public array $existing_images = [];     // [ ['id'=>…, 'url'=>…, 'alt'=>…, 'is_primary'=>…] ]
    public ?int $primary_image_id = null;   // id of the existing image marked primary

    // Tags & Attributes
    public string $tag_input        = '';
    public array $selected_tags     = [];
    public string $attr_key         = '';
    public string $attr_value       = '';
    public array $pending_attributes = [];
    public bool|int $editing_attribute_index = false; // false = adding new, else index into pending_attributes

    // ── Flash Sale Fields ───────────────────────────────────────────────────────
    public bool   $is_flash_sale   = false;
    public $flash_price            = '';
    public $flash_starts_at        = '';
    public $flash_ends_at          = '';
    // Variants
    public string $v_sku           = '';
    public string $v_variant_title = '';
    public string $v_attr_name     = '';
    public string $v_attr_value    = '';
    public $v_price_adj            = 0;
    public $v_price_override       = '';
    public $v_image_id             = '';
    public bool   $v_track_stock   = true;
    public $v_stock                = 0;
    public array $pending_variants = [];
    public $editing_variant_ref        = null;  // variant id (edit mode) or pending_variants index (create mode), null = adding new
    public bool $editing_variant_persisted = false; // true if editing_variant_ref points at a DB-persisted variant

    // ── Mount ──────────────────────────────────────────────────────────────────

    public function mount(?Product $product = null): void
    {
        if ($product && $product->exists) {
            $this->product = $product->load(['tags', 'attributes', 'variants.image']);
            $this->isEditMode   = true;
            $this->name         = $product->name;
            $this->slug         = $product->slug;
            $this->category_id  = $product->category_id;
            $this->base_price   = $product->base_price;
            $this->status       = $product->status;
            $this->discount_price = $product->discount_price;
            $this->short_description = $product->short_description ?? '';
            $this->description  = $product->description ?? '';
            $this->is_active    = $product->is_active;
            $this->is_featured  = $product->is_featured;
            $this->has_landing_page = $product->has_landing_page;
                        $this->is_flash_sale   = $product->is_flash_sale;
            $this->is_free_shipping = $product->is_free_shipping;
            $this->weight_grams     = $product->weight_grams ?? '';
            $this->flash_price     = $product->flash_price;
            $this->flash_starts_at = $product->flash_starts_at?->format('Y-m-d\TH:i');
            $this->flash_ends_at   = $product->flash_ends_at?->format('Y-m-d\TH:i');
            $this->stock_quantity      = $product->stock_quantity;
            $this->low_stock_threshold = $product->low_stock_threshold;
            $this->track_stock         = $product->track_stock;

            $this->meta_title       = $product->meta_title ?? '';
            $this->meta_description = $product->meta_description ?? '';
            $this->meta_keywords    = $product->meta_keywords ?? '';

            $this->category_ids = $product->categories->pluck('id')->toArray();

            foreach ($product->faqs as $faq) {
                $this->pending_faqs[] = [
                    'id'             => $faq->id,
                    'question'       => $faq->question,
                    'answer'         => $faq->answer,
                    'faq_library_id' => $faq->faq_library_id,
                ];
            }

            $this->selected_tags = $product->tags->pluck('name')->toArray();

            foreach ($product->attributes as $attr) {
                $this->pending_attributes[] = [
                    'key'   => $attr->attribute_key,
                    'value' => $attr->attribute_value,
                ];
            }

            // Load existing gallery images
            $this->existing_images = $product->getMedia('images')->map(fn($media) => [
                'id'         => $media->id,
                'url'        => $media->getUrl(),
                'webp'       => $media->getUrl('webp'),
                'thumb'      => $media->getUrl('thumb'),
                'alt'        => $media->name,
                'is_primary' => $media->getCustomProperty('is_primary', false),
                'sort_order' => $media->order_column,
            ])->values()->toArray();

            $primary = collect($this->existing_images)->firstWhere('is_primary', true);
            $this->primary_image_id = $primary['id'] ?? null;
        } else {
            $this->product = new Product();
        }
    }

    // ── Slug auto-generation ──────────────────────────────────────────────────

    public function updatedName(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    // ── Tag Methods ───────────────────────────────────────────────────────────

    public function addTag(): void
    {
        $name = trim($this->tag_input);
        if ($name && !in_array($name, $this->selected_tags)) {
            $this->selected_tags[] = $name;
        }
        $this->tag_input = '';
    }

    public function removeTag(int $index): void
    {
        unset($this->selected_tags[$index]);
        $this->selected_tags = array_values($this->selected_tags);
    }

    public function updatedTagInput(string $value): void
    {
        // Handles a single trailing comma AND pasted text containing multiple
        // commas (e.g. "red, blue, green") — previously only the first tag
        // was ever captured because the check bailed after one addTag() call.
        if (!str_contains($value, ',')) {
            return;
        }

        $parts = explode(',', $value);
        $hasTrailingComma = str_ends_with($value, ',');

        // The last segment is left in the input box if there's no trailing
        // comma yet (user is still typing it); otherwise everything is a
        // completed tag.
        $remainder = $hasTrailingComma ? '' : array_pop($parts);

        foreach ($parts as $part) {
            $name = trim($part);
            if ($name !== '' && !in_array($name, $this->selected_tags, true)) {
                $this->selected_tags[] = $name;
            }
        }

        $this->tag_input = $remainder;
    }

    // ── Attribute Methods ─────────────────────────────────────────────────────

    public function editAttribute(int $index): void
    {
        if (! isset($this->pending_attributes[$index])) {
            return;
        }

        $this->attr_key   = $this->pending_attributes[$index]['key'];
        $this->attr_value = $this->pending_attributes[$index]['value'];
        $this->editing_attribute_index = $index;
    }

    public function cancelAttributeEdit(): void
    {
        $this->reset(['attr_key', 'attr_value']);
        $this->editing_attribute_index = false;
    }

    public function addAttribute(): void
    {
        $this->validateOnly('attr_key',   ['attr_key'   => 'required|string']);
        $this->validateOnly('attr_value', ['attr_value' => 'required|string']);

        $data = [
            'key'   => trim($this->attr_key),
            'value' => trim($this->attr_value),
        ];

        if ($this->editing_attribute_index !== false) {
            $this->pending_attributes[$this->editing_attribute_index] = $data;
            $this->editing_attribute_index = false;
        } else {
            $this->pending_attributes[] = $data;
        }

        $this->reset(['attr_key', 'attr_value']);
    }

    public function removeAttribute(int $index): void
    {
        unset($this->pending_attributes[$index]);
        $this->pending_attributes = array_values($this->pending_attributes);

        // If the row being edited was removed (or shifted), drop out of edit mode
        // rather than risk saving over the wrong row.
        if ($this->editing_attribute_index !== false) {
            $this->cancelAttributeEdit();
        }
    }

    // ── FAQ Methods ───────────────────────────────────────────────────────────

    public function editFaq(int $index): void
    {
        if (! isset($this->pending_faqs[$index])) {
            return;
        }

        $this->faq_question = $this->pending_faqs[$index]['question'];
        $this->faq_answer   = $this->pending_faqs[$index]['answer'];
        $this->editing_faq_index = $index;
    }

    public function cancelFaqEdit(): void
    {
        $this->reset(['faq_question', 'faq_answer']);
        $this->editing_faq_index = false;
    }

    public function addFaq(): void
    {
        $this->validate([
            'faq_question' => 'required|string|max:255',
            'faq_answer'   => 'required|string|max:5000',
        ]);

        if ($this->editing_faq_index !== false) {
            // Preserve id / faq_library_id from the row being edited.
            $existing = $this->pending_faqs[$this->editing_faq_index];
            $this->pending_faqs[$this->editing_faq_index] = [
                'id'             => $existing['id'] ?? null,
                'question'       => trim($this->faq_question),
                'answer'         => trim($this->faq_answer),
                'faq_library_id' => $existing['faq_library_id'] ?? null,
            ];
            $this->editing_faq_index = false;
        } else {
            $this->pending_faqs[] = [
                'id'             => null,
                'question'       => trim($this->faq_question),
                'answer'         => trim($this->faq_answer),
                'faq_library_id' => null,
            ];
        }

        $this->reset(['faq_question', 'faq_answer']);
    }

    /** Pull a question/answer from the reusable library instead of typing it. */
    public function importFaqFromLibrary(): void
    {
        if (!$this->faq_library_pick) {
            return;
        }

        $libraryFaq = \App\Models\FaqLibrary::find($this->faq_library_pick);
        if (!$libraryFaq) {
            return;
        }

        $this->pending_faqs[] = [
            'id'             => null,
            'question'       => $libraryFaq->question,
            'answer'         => $libraryFaq->answer,
            'faq_library_id' => $libraryFaq->id,
        ];

        $this->faq_library_pick = '';
    }

    public function removeFaq(int $index): void
    {
        unset($this->pending_faqs[$index]);
        $this->pending_faqs = array_values($this->pending_faqs);

        if ($this->editing_faq_index !== false) {
            $this->cancelFaqEdit();
        }
    }

    // ── Gallery Methods ───────────────────────────────────────────────────────

    public function updatedNewImages(): void
    {
        if ($this->isEditMode) {
            $this->persistNewImages();
            $this->new_images = [];
            $this->refreshExistingImages();
        }
    }

    private function persistNewImages(): void
    {
        $isFirst = $this->product->getMedia('images')->isEmpty();

        foreach ($this->new_images as $i => $file) {
            $media = $this->product
                ->addMedia($file->getRealPath())
                ->usingName($this->product->name)
                ->usingFileName(Str::uuid() . '.' . $file->getClientOriginalExtension())
                ->toMediaCollection('images');

            // Mark first image as primary using custom property
            if ($isFirst && $i === 0) {
                $media->setCustomProperty('is_primary', true)->save();
                $this->primary_image_id = $media->id;
            }
        }
    }

    private function refreshExistingImages(): void
    {
        $this->existing_images = $this->product->getMedia('images')->map(fn($media) => [
            'id'         => $media->id,
            'url'        => $media->getUrl(),
            'webp'       => $media->getUrl('webp'),
            'thumb'      => $media->getUrl('thumb'),
            'alt'        => $media->name,
            'is_primary' => $media->getCustomProperty('is_primary', false),
            'sort_order' => $media->order_column,
        ])->values()->toArray();
    }

    public function setPrimaryImage(int $imageId): void
    {
        if (!$this->isEditMode) return;

        // Clear all primary flags
        foreach ($this->product->getMedia('images') as $media) {
            $media->setCustomProperty('is_primary', false)->save();
        }

        // Set new primary
        $media = $this->product->getMedia('images')->firstWhere('id', $imageId);
        if ($media) {
            $media->setCustomProperty('is_primary', true)->save();
            $this->primary_image_id = $imageId;
        }

        $this->refreshExistingImages();
    }

    public function deleteImage(int $imageId): void
    {
        if (!$this->isEditMode) return;

        $media = $this->product->getMedia('images')->firstWhere('id', $imageId);
        if ($media) {
            $wasPrimary = $media->getCustomProperty('is_primary', false);
            $media->delete();

            if ($wasPrimary) {
                $first = $this->product->fresh()->getMedia('images')->first();
                if ($first) {
                    $first->setCustomProperty('is_primary', true)->save();
                    $this->primary_image_id = $first->id;
                } else {
                    $this->primary_image_id = null;
                }
            }
        }

        $this->refreshExistingImages();
    }

    public function updateImageAlt(int $imageId, string $alt): void
    {
        if (!$this->isEditMode) return;
        $media = $this->product->getMedia('images')->firstWhere('id', $imageId);
        if ($media) {
            $media->name = $alt;
            $media->save();
        }
        $this->refreshExistingImages();
    }

    // ── Variant Methods ───────────────────────────────────────────────────────

    /** @param int|string $ref Variant id when isEditMode, otherwise the pending_variants array index. */
    public function editVariant($ref): void
    {
        if ($this->isEditMode) {
            $variant = $this->product->variants->firstWhere('id', (int) $ref);
            if (! $variant) {
                return;
            }

            $this->v_sku            = $variant->sku;
            $this->v_variant_title  = $variant->variant_title ?? '';
            $this->v_attr_name      = $variant->attribute_name;
            $this->v_attr_value     = $variant->attribute_value;
            $this->v_price_adj      = $variant->price_adjustment;
            $this->v_price_override = $variant->price_override ?? '';
            $this->v_image_id       = $variant->image_id ?? '';
            $this->v_track_stock    = $variant->track_stock;
            $this->v_stock          = $variant->stock_quantity;
            $this->editing_variant_persisted = true;
        } else {
            if (! isset($this->pending_variants[$ref])) {
                return;
            }

            $variant = $this->pending_variants[$ref];
            $this->v_sku            = $variant['sku'];
            $this->v_variant_title  = $variant['variant_title'] ?? '';
            $this->v_attr_name      = $variant['attribute_name'];
            $this->v_attr_value     = $variant['attribute_value'];
            $this->v_price_adj      = $variant['price_adjustment'];
            $this->v_price_override = $variant['price_override'] ?? '';
            $this->v_image_id       = $variant['image_id'] ?? '';
            $this->v_track_stock    = $variant['track_stock'] ?? true;
            $this->v_stock          = $variant['stock_quantity'];
            $this->editing_variant_persisted = false;
        }

        $this->editing_variant_ref = $ref;
    }

    public function cancelVariantEdit(): void
    {
        $this->reset([
            'v_sku', 'v_variant_title', 'v_attr_name', 'v_attr_value',
            'v_price_adj', 'v_price_override', 'v_image_id', 'v_track_stock', 'v_stock',
        ]);
        $this->editing_variant_ref = null;
        $this->editing_variant_persisted = false;
    }

    public function addVariant(): void
    {
        $this->validate([
            'v_sku'            => 'required|string',
            'v_variant_title'  => 'nullable|string|max:255',
            'v_attr_name'      => 'required|string',
            'v_attr_value'     => 'required|string',
            'v_price_adj'      => 'required|numeric',
            'v_price_override' => 'nullable|numeric|min:0',
            'v_image_id'       => 'nullable|integer|exists:media,id',
            'v_track_stock'    => 'boolean',
            // Stock quantity is only meaningful when tracking is on, but we still
            // store whatever number is present so re-enabling tracking later
            // doesn't silently reset it to zero.
            'v_stock'          => 'required|integer|min:0',
        ]);

        $variantData = [
            'sku'              => strtoupper($this->v_sku),
            'variant_title'    => trim($this->v_variant_title) !== '' ? trim($this->v_variant_title) : null,
            'attribute_name'   => $this->v_attr_name,
            'attribute_value'  => $this->v_attr_value,
            'price_adjustment' => $this->v_price_adj,
            'price_override'   => $this->v_price_override !== '' ? $this->v_price_override : null,
            'image_id'         => $this->v_image_id !== '' ? $this->v_image_id : null,
            'track_stock'      => $this->v_track_stock,
            'stock_quantity'   => $this->v_stock,
        ];

        if ($this->editing_variant_ref !== null) {
            if ($this->editing_variant_persisted) {
                $this->product->variants()->where('id', (int) $this->editing_variant_ref)->update($variantData);
                $this->product->refresh();
                session()->flash('variant_success', 'Variant updated.');
            } else {
                $this->pending_variants[$this->editing_variant_ref] = $variantData;
            }
            $this->editing_variant_ref = null;
            $this->editing_variant_persisted = false;
        } elseif ($this->isEditMode) {
            // Append new variants to the end of the list.
            $nextOrder = ((int) $this->product->variants()->reorder()->max('sort_order')) + 1;

            $this->product->variants()->create($variantData + ['sort_order' => $nextOrder]);
            $this->product->refresh();
            session()->flash('variant_success', 'Variant saved.');
        } else {
            $this->pending_variants[] = $variantData;
        }

        $this->reset([
            'v_sku', 'v_variant_title', 'v_attr_name', 'v_attr_value',
            'v_price_adj', 'v_price_override', 'v_image_id', 'v_track_stock', 'v_stock',
        ]);
    }

    /**
     * Called by wire:sort when a variant row is dropped in a new position.
     *
     * @param int|string $item     Variant id (edit mode) or pending_variants index (create mode).
     * @param int        $position New zero-based position in the list.
     */
    public function sortVariant($item, int $position): void
    {
        if ($this->isEditMode) {
            $ids = $this->product->variants()
                ->reorder()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $from = array_search((int) $item, $ids, true);
            if ($from === false) {
                return; // Not a variant of this product.
            }

            array_splice($ids, $from, 1);
            $position = max(0, min($position, count($ids)));
            array_splice($ids, $position, 0, [(int) $item]);

            \Illuminate\Support\Facades\DB::transaction(function () use ($ids) {
                foreach ($ids as $order => $id) {
                    $this->product->variants()->where('id', $id)->update(['sort_order' => $order]);
                }
            });

            $this->product->refresh();
        } else {
            $from = (int) $item;
            if (! isset($this->pending_variants[$from])) {
                return;
            }

            $moved = array_splice($this->pending_variants, $from, 1);
            $position = max(0, min($position, count($this->pending_variants)));
            array_splice($this->pending_variants, $position, 0, $moved);

            // In create mode the edit reference is an array index, which just shifted.
            if ($this->editing_variant_ref !== null) {
                $this->cancelVariantEdit();
            }
        }
    }

    public function removeVariant(int $indexOrId): void
    {
        if ($this->isEditMode) {
            $this->product->variants()->findOrFail($indexOrId)->delete();
            $this->product->refresh();
        } else {
            unset($this->pending_variants[$indexOrId]);
            $this->pending_variants = array_values($this->pending_variants);
        }

        // Bail out of an in-progress edit if its row no longer exists.
        if ($this->editing_variant_ref !== null) {
            $this->cancelVariantEdit();
        }
    }

    // ── Category Methods ──────────────────────────────────────────────────────

    /**
     * Toggle a category on/off in the "also show in" (secondary) list.
     *
     * If no primary category has been chosen yet, the first category the user
     * checks is promoted to primary instead of being added as secondary — a
     * product always needs exactly one primary category, and silently
     * rejecting the click (leaving the old "required" validation error) was
     * confusing since nothing on screen explained why it failed.
     */
    public function toggleSecondaryCategory($categoryId): void
    {
        $categoryId = (int) $categoryId;

        // Uncheck
        if (in_array($categoryId, $this->category_ids, true)) {
            $this->category_ids = array_values(array_diff($this->category_ids, [$categoryId]));
            return;
        }

        // Check, no primary yet -> promote to primary
        if ($this->category_id === '' || $this->category_id === null) {
            $this->category_id = $categoryId;
            return;
        }

        // Check, primary already set -> add as secondary
        if (!in_array($categoryId, $this->category_ids, true)) {
            $this->category_ids[] = $categoryId;
        }
    }

    /**
     * Flatten active categories into parent -> children order with a `depth`
     * marker, so the view can render an indented tree instead of a flat,
     * unordered list that gives no sense of which categories are top-level.
     */
    private function getCategoryTree(): \Illuminate\Support\Collection
    {
        $all = Category::where('is_active', true)->orderBy('name')->get();

        $parents = $all->whereNull('parent_id');

        $tree = collect();

        foreach ($parents as $parent) {
            $tree->push((object) [
                'id'        => $parent->id,
                'name'      => $parent->name,
                'depth'     => 0,
                'is_parent' => true,
            ]);

            foreach ($all->where('parent_id', $parent->id) as $child) {
                $tree->push((object) [
                    'id'        => $child->id,
                    'name'      => $child->name,
                    'depth'     => 1,
                    'is_parent' => false,
                ]);
            }
        }

        // Categories whose parent_id points to an inactive/missing parent —
        // still show them (as top-level) rather than silently hiding them.
        $seenIds = $tree->pluck('id');
        foreach ($all->reject(fn ($c) => $seenIds->contains($c->id)) as $orphan) {
            $tree->push((object) [
                'id'        => $orphan->id,
                'name'      => $orphan->name,
                'depth'     => 0,
                'is_parent' => true,
            ]);
        }

        return $tree;
    }

    // ── Save ──────────────────────────────────────────────────────────────────

    public function save(): void
    {
        $this->validate([
            'name'        => 'required|string|max:255',
            'slug'        => 'required|string|max:255|unique:products,slug,' . ($this->product->id ?? 'NULL'),
            'category_id' => 'required|exists:categories,id',
            'base_price'  => 'required|numeric|min:0',
            'flash_price'     => 'nullable|numeric|min:0|lt:base_price',
            'flash_starts_at' => 'nullable|date',
            'flash_ends_at'   => 'nullable|date|after:flash_starts_at',
            'stock_quantity'      => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'weight_grams'        => 'nullable|integer|min:1|max:25000',
        ]);

        $this->product->fill([
            'name'                => $this->name,
            'slug'                => $this->slug,
            'category_id'         => $this->category_id,
            'base_price'          => $this->base_price,
            'discount_price'      => $this->discount_price ?: null,
            'short_description'   => $this->short_description,
            'description'         => $this->description,
            'is_active'           => $this->is_active,
            'is_featured'         => $this->is_featured,
            'has_landing_page'    => $this->has_landing_page,
            'is_flash_sale'    => $this->is_flash_sale,
            'is_free_shipping' => $this->is_free_shipping,
            'weight_grams'     => ($this->weight_grams !== '' && $this->weight_grams !== null) ? (int) $this->weight_grams : null,
            'flash_price'      => $this->is_flash_sale ? $this->flash_price : null,
            'flash_starts_at' => $this->is_flash_sale ? $this->flash_starts_at : null,
            'flash_ends_at'   => $this->is_flash_sale ? $this->flash_ends_at : null,
            'track_stock'         => $this->track_stock,
            'stock_quantity'      => $this->stock_quantity,
            'low_stock_threshold' => $this->low_stock_threshold,
            // Fallback chain: explicit SEO value, else sensible defaults from content.
            'meta_title'          => $this->meta_title ?: $this->name,
            'meta_description'    => $this->meta_description ?: Str::limit(strip_tags($this->short_description ?: $this->description), 160),
            'meta_keywords'       => $this->meta_keywords ?: null,
        ]);
        $this->product->save();

        // Secondary categories
        $this->product->categories()->sync($this->category_ids);

        // Auto-capture any spec/FAQ still sitting in the input fields but never
        // explicitly "Added" — prevents silent data loss on save.
        if (trim($this->attr_key) !== '' && trim($this->attr_value) !== '') {
            $this->pending_attributes[] = [
                'key'   => trim($this->attr_key),
                'value' => trim($this->attr_value),
            ];
            $this->reset(['attr_key', 'attr_value']);
        }

        if (trim($this->faq_question) !== '' && trim($this->faq_answer) !== '') {
            $this->pending_faqs[] = [
                'id'             => null,
                'question'       => trim($this->faq_question),
                'answer'         => trim($this->faq_answer),
                'faq_library_id' => null,
            ];
            $this->reset(['faq_question', 'faq_answer']);
        }

        // Tags
        if (!empty($this->selected_tags)) {
            $tagIds = collect($this->selected_tags)->map(
                fn($t) => Tag::firstOrCreate(['name' => $t], ['slug' => Str::slug($t)])->id
            );
            $this->product->tags()->sync($tagIds);
        } else {
            $this->product->tags()->detach();
        }

        // Attributes
        $this->product->attributes()->delete();
        foreach ($this->pending_attributes as $i => $attr) {
            $this->product->attributes()->create([
                'attribute_key'   => $attr['key'],
                'attribute_value' => $attr['value'],
                'sort_order'      => $i,
            ]);
        }

        // FAQs
        $this->product->faqs()->delete();
        foreach ($this->pending_faqs as $i => $faq) {
            $this->product->faqs()->create([
                'question'       => $faq['question'],
                'answer'         => $faq['answer'],
                'faq_library_id' => $faq['faq_library_id'] ?? null,
                'sort_order'     => $i,
            ]);
        }

        // Gallery: persist any queued new images on create
        if (!$this->isEditMode && !empty($this->new_images)) {
            $this->persistNewImages();
        }

        // Variants (create mode only)
        if (!$this->isEditMode && count($this->pending_variants) > 0) {
            foreach ($this->pending_variants as $i => $v) {
                $this->product->variants()->create($v + ['sort_order' => $i]);
            }
        }

        session()->flash('success', $this->isEditMode ? 'Product updated!' : 'Product created successfully!');
        redirect()->route('admin.products');
    }

    // ── Render ────────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.admin.product-form', [
            'categories' => $this->getCategoryTree(),
            'allTags'    => Tag::orderBy('name')->pluck('name'),
            'faqLibrary' => \App\Models\FaqLibrary::orderBy('question')->get(),
        ])->title($this->isEditMode ? 'Edit Product' : 'Add New Product');
    }
}
