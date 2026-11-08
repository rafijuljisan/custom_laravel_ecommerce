<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Enforced by the route's can:products.create / can:products.edit middleware.
        return true;
    }

    /**
     * The Vue form posts multipart: one JSON "payload" field plus new_images[] files.
     * Decode the payload and merge it so normal validation rules apply.
     */
    protected function prepareForValidation(): void
    {
        $data = json_decode((string) $this->input('payload', ''), true);
        $data = is_array($data) ? $data : [];

        $data['variants'] = collect($data['variants'] ?? [])
            ->filter(fn ($v) => is_array($v))
            ->map(function (array $v) {
                $v['sku'] = strtoupper(trim((string) ($v['sku'] ?? '')));

                return $v;
            })
            ->values()
            ->all();

        $this->merge($data);
    }

    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'payload' => ['required', 'json'],

            'name'        => ['required', 'string', 'max:255'],
            'slug'        => ['required', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product?->id)],
            'status'      => ['required', Rule::in(['draft', 'published', 'archived'])],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'category_ids'   => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],

            'short_description' => ['nullable', 'string', 'max:65000'],
            'description'       => ['nullable', 'string', 'max:65000'],

            'base_price'     => ['required', 'numeric', 'min:0', 'max:99999999'],
            'discount_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'flash_price'    => ['nullable', 'numeric', 'min:0', 'lt:base_price'],
            'flash_starts_at' => ['nullable', 'date'],
            'flash_ends_at'   => [
                'nullable',
                'date',
                Rule::when($this->filled('flash_starts_at'), ['after:flash_starts_at']),
            ],

            'is_active'        => ['required', 'boolean'],
            'is_featured'      => ['required', 'boolean'],
            'has_landing_page' => ['required', 'boolean'],
            'is_free_shipping' => ['required', 'boolean'],
            'is_flash_sale'    => ['required', 'boolean'],

            'track_stock'         => ['required', 'boolean'],
            'stock_quantity'      => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'weight_grams'        => ['nullable', 'integer', 'min:1', 'max:25000'],

            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'meta_keywords'    => ['nullable', 'string', 'max:500'],

            'tags'   => ['nullable', 'array', 'max:50'],
            'tags.*' => ['string', 'max:100'],

            'specs'         => ['nullable', 'array', 'max:100'],
            'specs.*.key'   => ['required', 'string', 'max:255'],
            'specs.*.value' => ['required', 'string', 'max:1000'],

            'faqs'                  => ['nullable', 'array', 'max:100'],
            'faqs.*.question'       => ['required', 'string', 'max:255'],
            'faqs.*.answer'         => ['required', 'string', 'max:5000'],
            'faqs.*.faq_library_id' => ['nullable', 'integer'],

            'variants'                    => ['nullable', 'array', 'max:200'],
            'variants.*.id'               => ['nullable', 'integer'],
            'variants.*.sku'              => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-_\.]*$/'],
            'variants.*.variant_title'    => ['nullable', 'string', 'max:255'],
            'variants.*.attribute_name'   => ['required', 'string', 'max:100'],
            'variants.*.attribute_value'  => ['required', 'string', 'max:255'],
            'variants.*.price_adjustment' => ['required', 'numeric', 'between:-9999999,9999999'],
            'variants.*.price_override'   => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'variants.*.image_ref'        => ['nullable', 'string', 'regex:/^(existing|new):\d+$/'],
            'variants.*.track_stock'      => ['required', 'boolean'],
            'variants.*.stock_quantity'   => ['required', 'integer', 'min:0', 'max:1000000'],

            'new_images'       => ['nullable', 'array', 'max:20'],
            'new_images.*'     => ['file', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'delete_image_ids'   => ['nullable', 'array'],
            'delete_image_ids.*' => ['integer'],
            'primary_image'    => ['nullable', 'string', 'regex:/^(existing|new):\d+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'payload.required' => 'The form data did not arrive. The images may be too large; try fewer or smaller images.',
            'payload.json'     => 'The form data was corrupted. Please reload the page and try again.',

            'variants.*.sku.regex'         => 'SKU may only contain letters, numbers, dashes (-), underscores (_) and dots (.), and must start with a letter or number.',
            'variants.*.attribute_name.required'  => 'Attribute is required, e.g. Size, Color or Weight.',
            'variants.*.attribute_value.required' => 'Value is required, e.g. 500gm, Red or XL.',
            'variants.*.price_adjustment.required' => 'Price adjustment is required. Use 0 if the price does not change.',
            'variants.*.stock_quantity.integer'    => 'Stock quantity must be a whole number.',

            'new_images.*.mimes' => 'Images must be JPG, PNG, WEBP or GIF.',
            'new_images.*.max'   => 'Each image must be 5 MB or smaller.',
            'flash_price.lt'     => 'The flash price must be lower than the base price.',
        ];
    }

    public function attributes(): array
    {
        return [
            'base_price'          => 'base price',
            'discount_price'      => 'discount price',
            'flash_price'         => 'flash price',
            'flash_starts_at'     => 'flash sale start',
            'flash_ends_at'       => 'flash sale end',
            'stock_quantity'      => 'stock quantity',
            'low_stock_threshold' => 'low stock threshold',
            'weight_grams'        => 'weight',
            'category_id'         => 'category',

            'specs.*.key'   => 'spec name',
            'specs.*.value' => 'spec value',

            'faqs.*.question' => 'FAQ question',
            'faqs.*.answer'   => 'FAQ answer',

            'variants.*.sku'              => 'SKU',
            'variants.*.variant_title'    => 'variant title',
            'variants.*.attribute_name'   => 'attribute',
            'variants.*.attribute_value'  => 'value',
            'variants.*.price_adjustment' => 'price adjustment',
            'variants.*.price_override'   => 'override price',
            'variants.*.stock_quantity'   => 'stock quantity',
        ];
    }

    /**
     * Cross-field checks that plain rules can't express: SKU uniqueness (in the
     * list and across all products), duplicate attribute pairs, and image refs.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            /** @var Product|null $product */
            $product  = $this->route('product');
            $variants = $this->input('variants', []);

            $ownIds = $product
                ? $product->variants()->reorder()->pluck('id')->map(fn ($id) => (int) $id)->all()
                : [];

            $mediaIds  = $product
                ? $product->getMedia('images')->pluck('id')->map(fn ($id) => (int) $id)->all()
                : [];
            $deleted   = array_map('intval', (array) $this->input('delete_image_ids', []));
            $keepMedia = array_diff($mediaIds, $deleted);
            $newCount  = count((array) $this->file('new_images', []));

            $refOk = function (?string $ref) use ($keepMedia, $newCount): bool {
                if ($ref === null || $ref === '') {
                    return true;
                }

                [$kind, $n] = explode(':', $ref);

                return $kind === 'existing'
                    ? in_array((int) $n, $keepMedia, true)
                    : (int) $n < $newCount;
            };

            $seenSkus  = [];
            $seenPairs = [];

            foreach ($variants as $i => $variant) {
                if (! empty($variant['id']) && ! in_array((int) $variant['id'], $ownIds, true)) {
                    $v->errors()->add("variants.$i.id", 'This variant does not belong to this product.');
                }

                $sku = $variant['sku'] ?? '';
                if ($sku !== '') {
                    if (isset($seenSkus[$sku])) {
                        $v->errors()->add("variants.$i.sku", "The SKU \"{$sku}\" is used twice in the variants list.");
                    }
                    $seenSkus[$sku] = true;
                }

                $pair = mb_strtolower(trim($variant['attribute_name'])) . '|' . mb_strtolower(trim($variant['attribute_value']));
                if (isset($seenPairs[$pair])) {
                    $v->errors()->add(
                        "variants.$i.attribute_value",
                        "This product already has a variant with {$variant['attribute_name']}: {$variant['attribute_value']}."
                    );
                }
                $seenPairs[$pair] = true;

                if (! $refOk($variant['image_ref'] ?? null)) {
                    $v->errors()->add("variants.$i.image_ref", 'The selected variant image no longer exists.');
                }
            }

            if (! empty($seenSkus)) {
                $taken = ProductVariant::with('product:id,name')
                    ->whereIn('sku', array_map('strval', array_keys($seenSkus)))
                    ->when($ownIds, fn ($q) => $q->whereNotIn('id', $ownIds))
                    ->get()
                    ->keyBy('sku');

                foreach ($variants as $i => $variant) {
                    $existing = $taken->get($variant['sku'] ?? '');
                    if ($existing) {
                        $owner = $existing->product->name ?? ('#' . $existing->product_id);
                        $v->errors()->add(
                            "variants.$i.sku",
                            "The SKU \"{$variant['sku']}\" is already used by the product \"{$owner}\". SKUs must be unique across all products."
                        );
                    }
                }
            }

            if (! $refOk($this->input('primary_image'))) {
                $v->errors()->add('primary_image', 'The selected primary image no longer exists.');
            }
        });
    }
}
