<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithFileUploads;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use Livewire\Attributes\Layout;
use Illuminate\Support\Str;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Validation\ValidationException;

#[Layout('components.layouts.admin')]
class ProductForm extends Component
{
    use WithFileUploads;
    use \App\Livewire\Concerns\HandlesProductAiContent;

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
    public string $campaign_video_url = ''; // YouTube / Shorts link for the landing page video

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

    // ── Social proof (Facebook comment / review screenshots) ───────────────────
    public const MAX_PROOFS = 24;

    /** Staging area: the browser uploads already-cropped files here, then they are moved on. */
    public array $proof_uploads = [];
    public array $new_proofs = [];        // create mode: queued until "Publish"
    public array $existing_proofs = [];   // edit mode: [ ['id'=>…, 'url'=>…, 'thumb'=>…] ]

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
            $this->campaign_video_url = $product->campaign_video_url ?? '';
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

            $this->refreshExistingProofs();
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

    /**
     * Called by wire:sort when a gallery image is dropped in a new position.
     *
     * @param int|string $item     Media id (edit mode) or new_images index (create mode).
     * @param int        $position New zero-based position.
     */
    public function sortImage($item, int $position): void
    {
        if ($this->isEditMode) {
            $ids = $this->product->media()
                ->where('collection_name', 'images')
                ->orderBy('order_column')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $from = array_search((int) $item, $ids, true);
            if ($from === false) {
                return; // Not an image of this product.
            }

            array_splice($ids, $from, 1);
            $position = max(0, min($position, count($ids)));
            array_splice($ids, $position, 0, [(int) $item]);

            Media::setNewOrder($ids);

            // Drop the cached media relation so the refresh reads the new order.
            $this->product->unsetRelation('media');
            $this->refreshExistingImages();
            return;
        }

        $from = (int) $item;
        if (! isset($this->new_images[$from])) {
            return;
        }

        $moved    = array_splice($this->new_images, $from, 1);
        $position = max(0, min($position, count($this->new_images)));
        array_splice($this->new_images, $position, 0, $moved);
    }

    // ── Social Proof Methods ──────────────────────────────────────────────────

    /** Free slots left (saved + queued screenshots count together). */
    private function proofSlotsLeft(): int
    {
        return max(0, self::MAX_PROOFS - count($this->existing_proofs) - count($this->new_proofs));
    }

    private function refreshExistingProofs(): void
    {
        $this->product->unsetRelation('media');

        $this->existing_proofs = $this->product->getMedia('social_proof')
            ->map(fn ($media) => [
                'id'    => $media->id,
                'url'   => $media->getUrl(),
                'thumb' => $media->hasGeneratedConversion('proof_thumb')
                    ? $media->getUrl('proof_thumb')
                    : $media->getUrl(),
            ])
            ->values()
            ->toArray();
    }

    /**
     * Runs once the browser has uploaded the (already cropped) screenshots.
     * Edit mode saves them straight away; create mode queues them until Publish.
     */
    public function updatedProofUploads(): void
    {
        $this->resetErrorBag('proof_uploads');

        try {
            $this->validate([
                'proof_uploads'   => 'array',
                'proof_uploads.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            ], [
                'proof_uploads.*.image' => 'Each social proof file must be an image.',
                'proof_uploads.*.mimes' => 'Social proof images must be JPG, PNG or WebP.',
                'proof_uploads.*.max'   => 'Each social proof image must be 8 MB or smaller.',
            ]);
        } catch (ValidationException $e) {
            $this->proof_uploads = [];
            throw $e;
        }

        $files = array_values($this->proof_uploads);
        $this->proof_uploads = [];

        $slots = $this->proofSlotsLeft();
        if (count($files) > $slots) {
            $this->addError(
                'proof_uploads',
                'You can add at most ' . self::MAX_PROOFS . ' screenshots. Extra files were ignored.'
            );
            $files = array_slice($files, 0, $slots);
        }

        if (empty($files)) {
            return;
        }

        if ($this->isEditMode) {
            $this->persistProofs($files);
            $this->refreshExistingProofs();
        } else {
            foreach ($files as $file) {
                $this->new_proofs[] = $file;
            }
        }
    }

    /** @param \Livewire\Features\SupportFileUploads\TemporaryUploadedFile[] $files */
    private function persistProofs(array $files): void
    {
        foreach ($files as $file) {
            try {
                $extension = strtolower($file->getClientOriginalExtension() ?: ($file->extension() ?: 'jpg'));

                $this->product
                    ->addMedia($file->getRealPath())
                    ->usingName($this->product->name . ' social proof')
                    ->usingFileName(Str::uuid() . '.' . $extension)
                    ->toMediaCollection('social_proof');
            } catch (\Throwable $e) {
                Log::error('Social proof upload failed', [
                    'product_id' => $this->product->id,
                    'error'      => $e->getMessage(),
                ]);
                $this->addError('proof_uploads', 'One or more screenshots could not be saved. Please try again.');
            }
        }
    }

    public function deleteProof(int $mediaId): void
    {
        if (! $this->isEditMode) {
            return;
        }

        // Query through the relation so only this product's own screenshots can be deleted.
        $media = $this->product->media()
            ->where('collection_name', 'social_proof')
            ->where('id', $mediaId)
            ->first();

        $media?->delete();

        $this->refreshExistingProofs();
    }

    public function removeNewProof(int $index): void
    {
        if (! isset($this->new_proofs[$index])) {
            return;
        }

        unset($this->new_proofs[$index]);
        $this->new_proofs = array_values($this->new_proofs);
    }

    /**
     * Called by wire:sort when a screenshot is dropped in a new position.
     *
     * @param int|string $item     Media id (edit mode) or new_proofs index (create mode).
     * @param int        $position New zero-based position.
     */
    public function sortProof($item, int $position): void
    {
        if ($this->isEditMode) {
            $ids = $this->product->media()
                ->where('collection_name', 'social_proof')
                ->orderBy('order_column')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $from = array_search((int) $item, $ids, true);
            if ($from === false) {
                return;
            }

            array_splice($ids, $from, 1);
            $position = max(0, min($position, count($ids)));
            array_splice($ids, $position, 0, [(int) $item]);

            Media::setNewOrder($ids);

            $this->refreshExistingProofs();
            return;
        }

        $from = (int) $item;
        if (! isset($this->new_proofs[$from])) {
            return;
        }

        $moved    = array_splice($this->new_proofs, $from, 1);
        $position = max(0, min($position, count($this->new_proofs)));
        array_splice($this->new_proofs, $position, 0, $moved);
    }

    // ── Variant Methods ───────────────────────────────────────────────────────

    /** @param int|string $ref Variant id when isEditMode, otherwise the pending_variants array index. */
    public function editVariant($ref): void
    {
        $this->resetValidation();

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

        // ── Variant validation ────────────────────────────────────────────────────

    private const VARIANT_FIELDS = [
        'v_sku', 'v_variant_title', 'v_attr_name', 'v_attr_value',
        'v_price_adj', 'v_price_override', 'v_image_id', 'v_track_stock', 'v_stock',
    ];

    /** Live validation: runs when a variant field loses focus (wire:model.blur). */
    public function updated($property): void
    {
        if (! in_array($property, self::VARIANT_FIELDS, true)) {
            return;
        }

        if ($property === 'v_sku') {
            $this->v_sku = strtoupper(trim((string) $this->v_sku));
        }

        $this->validateOnly(
            $property,
            $this->variantRules(),
            $this->variantMessages(),
            $this->variantAttributes()
        );
    }

    private function variantRules(): array
    {
        $editingId = ($this->editing_variant_persisted && $this->editing_variant_ref !== null)
            ? (int) $this->editing_variant_ref
            : null;

        $editingIndex = (! $this->editing_variant_persisted && $this->editing_variant_ref !== null)
            ? (int) $this->editing_variant_ref
            : null;

        return [
            'v_sku' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^[A-Za-z0-9][A-Za-z0-9\-_\.]*$/',
                function ($attribute, $value, $fail) use ($editingId, $editingIndex) {
                    $sku = strtoupper(trim((string) $value));

                    // 1) Already saved in the database (any product)?
                    $existing = ProductVariant::with('product:id,name')
                        ->where('sku', $sku)
                        ->when($editingId, fn ($q) => $q->where('id', '!=', $editingId))
                        ->first();

                    if ($existing) {
                        $owner = ((int) $existing->product_id === (int) ($this->product->id ?? 0))
                            ? 'another variant of this product'
                            : 'the product "' . ($existing->product->name ?? ('#' . $existing->product_id)) . '"';

                        $fail("The SKU \"{$sku}\" is already used by {$owner}. SKUs must be unique across all products. Try a product-specific code such as \"PRODUCT-{$sku}\".");
                        return;
                    }

                    // 2) Already queued in this (unsaved) form?
                    foreach ($this->pending_variants as $i => $pending) {
                        if ($i === $editingIndex) {
                            continue;
                        }
                        if (strtoupper((string) ($pending['sku'] ?? '')) === $sku) {
                            $fail("The SKU \"{$sku}\" is already used by another variant in the list below.");
                            return;
                        }
                    }
                },
            ],
            'v_variant_title'  => 'nullable|string|max:255',
            'v_attr_name'      => 'required|string|max:100',
            'v_attr_value'     => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($editingId, $editingIndex) {
                    $name = mb_strtolower(trim((string) $this->v_attr_name));
                    $val  = mb_strtolower(trim((string) $value));

                    if ($name === '' || $val === '') {
                        return;
                    }

                    if ($this->isEditMode) {
                        $duplicate = $this->product->variants()
                            ->reorder()
                            ->whereRaw('LOWER(attribute_name) = ?', [$name])
                            ->whereRaw('LOWER(attribute_value) = ?', [$val])
                            ->when($editingId, fn ($q) => $q->where('id', '!=', $editingId))
                            ->exists();
                    } else {
                        $duplicate = false;
                        foreach ($this->pending_variants as $i => $pending) {
                            if ($i === $editingIndex) {
                                continue;
                            }
                            if (mb_strtolower(trim((string) $pending['attribute_name'])) === $name
                                && mb_strtolower(trim((string) $pending['attribute_value'])) === $val) {
                                $duplicate = true;
                                break;
                            }
                        }
                    }

                    if ($duplicate) {
                        $fail("This product already has a variant with {$this->v_attr_name}: {$value}. Edit the existing variant instead of adding it twice.");
                    }
                },
            ],
            'v_price_adj'      => 'required|numeric|between:-9999999,9999999',
            'v_price_override' => 'nullable|numeric|min:0|max:9999999',
            'v_image_id'       => 'nullable|integer|exists:media,id',
            'v_track_stock'    => 'boolean',
            // Stock is kept even when tracking is off, so re-enabling tracking later
            // doesn't silently reset the quantity to zero.
            'v_stock'          => 'required|integer|min:0|max:1000000',
        ];
    }

    private function variantMessages(): array
    {
        return [
            'v_sku.string'   => 'SKU must be text.',
            'v_sku.max'      => 'SKU is too long (maximum 100 characters).',
            'v_sku.regex'    => 'SKU may only contain letters, numbers, dashes (-), underscores (_) and dots (.). No spaces or special characters, and it must start with a letter or number.',

            'v_variant_title.string' => 'Variant title must be text.',
            'v_variant_title.max'    => 'Variant title is too long (maximum 255 characters).',

            'v_attr_name.required' => 'Attribute is required. Enter what varies, e.g. Size, Color or Weight.',
            'v_attr_name.max'      => 'Attribute name is too long (maximum 100 characters).',

            'v_attr_value.required' => 'Value is required. Enter the option, e.g. 500gm, Red or XL.',
            'v_attr_value.max'      => 'Value is too long (maximum 255 characters).',

            'v_price_adj.required' => 'Price adjustment is required. Enter 0 if the price does not change.',
            'v_price_adj.numeric'  => 'Price adjustment must be a number, e.g. 50 or -20.',
            'v_price_adj.between'  => 'Price adjustment is out of the allowed range.',

            'v_price_override.numeric' => 'Override price must be a number, e.g. 1200.',
            'v_price_override.min'     => 'Override price cannot be negative.',
            'v_price_override.max'     => 'Override price is too large.',

            'v_image_id.integer' => 'Please pick a valid image from the gallery.',
            'v_image_id.exists'  => 'The selected image no longer exists. Pick another one or choose "None".',

            'v_track_stock.boolean' => 'Stock tracking must be on or off.',

            'v_stock.required' => 'Stock quantity is required. Enter 0 if there is none.',
            'v_stock.integer'  => 'Stock quantity must be a whole number (no decimals).',
            'v_stock.min'      => 'Stock quantity cannot be negative.',
            'v_stock.max'      => 'Stock quantity is too large.',
        ];
    }

    private function variantAttributes(): array
    {
        return [
            'v_sku'            => 'SKU',
            'v_variant_title'  => 'variant title',
            'v_attr_name'      => 'attribute',
            'v_attr_value'     => 'value',
            'v_price_adj'      => 'price adjustment',
            'v_price_override' => 'override price',
            'v_image_id'       => 'variant image',
            'v_track_stock'    => 'stock tracking',
            'v_stock'          => 'stock quantity',
        ];
    }

    // ── Variant actions ───────────────────────────────────────────────────────

    /** True if the SKU is used by any saved variant or any queued (unsaved) variant. */
    private function skuTaken(string $sku, ?int $editingId, ?int $editingIndex): bool
    {
        $inDatabase = ProductVariant::where('sku', $sku)
            ->when($editingId, fn ($q) => $q->where('id', '!=', $editingId))
            ->exists();

        if ($inDatabase) {
            return true;
        }

        foreach ($this->pending_variants as $i => $pending) {
            if ($i === $editingIndex) {
                continue;
            }
            if (strtoupper((string) ($pending['sku'] ?? '')) === $sku) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a unique SKU, e.g. P54-500GM (edit mode) or CHURISHU-500GM (create mode).
     * Appends -2, -3, ... if the code is already taken.
     */
    private function generateSku(): string
    {
        $editingId = ($this->editing_variant_persisted && $this->editing_variant_ref !== null)
            ? (int) $this->editing_variant_ref
            : null;

        $editingIndex = (! $this->editing_variant_persisted && $this->editing_variant_ref !== null)
            ? (int) $this->editing_variant_ref
            : null;

        // Prefix: product id when it exists, otherwise a short code from the slug/name.
        if ($this->isEditMode && $this->product?->id) {
            $prefix = 'P' . $this->product->id;
        } else {
            $source = Str::ascii((string) ($this->slug !== '' ? $this->slug : $this->name));
            $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $source), 0, 8));
            if ($prefix === '') {
                $prefix = 'PRD';
            }
        }

        // Suffix: the variant value (500gm -> 500GM), or V{n} if it has no letters/digits.
        $suffix = strtoupper(substr(
            preg_replace('/[^A-Za-z0-9]/', '', Str::ascii(trim($this->v_attr_value))),
            0,
            20
        ));
        if ($suffix === '') {
            $count  = $this->isEditMode ? $this->product->variants()->count() : count($this->pending_variants);
            $suffix = 'V' . ($count + 1);
        }

        $base = $prefix . '-' . $suffix;
        $sku  = $base;
        $n    = 2;

        while ($this->skuTaken($sku, $editingId, $editingIndex)) {
            $sku = $base . '-' . $n++;
        }

        return $sku;
    }

    public function cancelVariantEdit(): void
    {
        $this->reset([
            'v_sku', 'v_variant_title', 'v_attr_name', 'v_attr_value',
            'v_price_adj', 'v_price_override', 'v_image_id', 'v_track_stock', 'v_stock',
        ]);
        $this->resetValidation();
        $this->editing_variant_ref = null;
        $this->editing_variant_persisted = false;
    }

    public function addVariant(): void
    {
        $this->v_sku = strtoupper(trim((string) $this->v_sku));

        $this->validate(
            $this->variantRules(),
            $this->variantMessages(),
            $this->variantAttributes()
        );

        // SKU left blank: generate a unique one from the product and the variant value.
        if ($this->v_sku === '') {
            $this->v_sku = $this->generateSku();
        }

        $variantData = [
            'sku'              => $this->v_sku,
            'variant_title'    => trim((string) $this->v_variant_title) !== '' ? trim($this->v_variant_title) : null,
            'attribute_name'   => trim($this->v_attr_name),
            'attribute_value'  => trim($this->v_attr_value),
            'price_adjustment' => $this->v_price_adj,
            'price_override'   => $this->v_price_override !== '' ? $this->v_price_override : null,
            'image_id'         => $this->v_image_id !== '' ? $this->v_image_id : null,
            'track_stock'      => $this->v_track_stock,
            'stock_quantity'   => $this->v_stock,
        ];

        try {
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
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Last line of defence: someone else took this SKU between validation and insert.
            $this->addError('v_sku', "The SKU \"{$this->v_sku}\" was just taken by another variant. Please use a different SKU.");
            return;
        }

        $this->reset([
            'v_sku', 'v_variant_title', 'v_attr_name', 'v_attr_value',
            'v_price_adj', 'v_price_override', 'v_image_id', 'v_track_stock', 'v_stock',
        ]);
        $this->resetValidation();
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
            'campaign_video_url'  => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if (trim((string) $value) === '') {
                        return;
                    }
                    if (! (new Product(['campaign_video_url' => $value]))->campaign_video_id) {
                        $fail('Please enter a valid YouTube link (watch, youtu.be or Shorts).');
                    }
                },
            ],
        ]);

        // Create mode: queued variants are only inserted at the end, so make sure none of
        // their SKUs were taken (or duplicated) in the meantime, before anything is saved.
        if (! $this->isEditMode && count($this->pending_variants) > 0) {
            $skus = collect($this->pending_variants)
                ->pluck('sku')
                ->map(fn ($s) => strtoupper((string) $s));

            $conflicts = $skus->duplicates()
                ->merge(ProductVariant::whereIn('sku', $skus->all())->pluck('sku'))
                ->unique()
                ->values();

            if ($conflicts->isNotEmpty()) {
                $this->addError(
                    'pending_variants',
                    'Cannot publish: these variant SKUs are duplicated or already used by another product: '
                    . $conflicts->implode(', ') . '. Edit or remove them in the variants list, then try again.'
                );
                return;
            }
        }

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
            'campaign_video_url' => trim($this->campaign_video_url) !== '' ? trim($this->campaign_video_url) : null,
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

        // Social proof: persist queued screenshots on create (edit mode saves instantly)
        if (!$this->isEditMode && !empty($this->new_proofs)) {
            $this->persistProofs($this->new_proofs);
            $this->new_proofs = [];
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
