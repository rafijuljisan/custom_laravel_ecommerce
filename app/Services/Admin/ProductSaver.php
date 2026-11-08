<?php

namespace App\Services\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductSaver
{
    /**
     * Persist the whole product form (core fields, relations, images, variants) atomically.
     *
     * @param  array<string, mixed>  $data       Validated payload
     * @param  array<int, UploadedFile>  $newImages
     */
    public function save(Product $product, array $data, array $newImages = []): Product
    {
        return DB::transaction(function () use ($product, $data, $newImages) {
            $this->saveCore($product, $data);

            $product->categories()->sync(
                array_values(array_diff($data['category_ids'] ?? [], [(int) $data['category_id']]))
            );

            $this->syncTags($product, $data['tags'] ?? []);
            $this->syncSpecs($product, $data['specs'] ?? []);
            $this->syncFaqs($product, $data['faqs'] ?? []);

            $newMediaIds = $this->syncImages($product, $data, array_values($newImages));
            $this->syncVariants($product, $data['variants'] ?? [], $newMediaIds);

            return $product->fresh();
        });
    }

    private function saveCore(Product $product, array $data): void
    {
        $isFlash = (bool) $data['is_flash_sale'];

        $product->fill([
            'name'                => trim($data['name']),
            'slug'                => trim($data['slug']),
            'category_id'         => $data['category_id'],
            'base_price'          => $data['base_price'],
            'discount_price'      => ! empty($data['discount_price']) ? $data['discount_price'] : null,
            'short_description'   => $data['short_description'] ?? '',
            'description'         => $data['description'] ?? '',
            'is_active'           => (bool) $data['is_active'],
            'is_featured'         => (bool) $data['is_featured'],
            'has_landing_page'    => (bool) $data['has_landing_page'],
            'is_flash_sale'       => $isFlash,
            'is_free_shipping'    => (bool) $data['is_free_shipping'],
            'weight_grams'        => isset($data['weight_grams']) && $data['weight_grams'] !== '' ? (int) $data['weight_grams'] : null,
            'flash_price'         => $isFlash ? ($data['flash_price'] ?? null) : null,
            'flash_starts_at'     => $isFlash ? ($data['flash_starts_at'] ?? null) : null,
            'flash_ends_at'       => $isFlash ? ($data['flash_ends_at'] ?? null) : null,
            'track_stock'         => (bool) $data['track_stock'],
            'stock_quantity'      => (int) $data['stock_quantity'],
            'low_stock_threshold' => (int) $data['low_stock_threshold'],
            'meta_title'          => ! empty($data['meta_title']) ? $data['meta_title'] : trim($data['name']),
            'meta_description'    => ! empty($data['meta_description'])
                ? $data['meta_description']
                : Str::limit(strip_tags((string) (($data['short_description'] ?? '') ?: ($data['description'] ?? ''))), 160),
            'meta_keywords'       => ! empty($data['meta_keywords']) ? $data['meta_keywords'] : null,
        ]);

        // Assigned directly so it is saved regardless of the model's $fillable list.
        $product->status = $data['status'];
        $product->save();
    }

    private function syncTags(Product $product, array $tags): void
    {
        $names = collect($tags)->map(fn ($t) => trim((string) $t))->filter()->unique()->values();

        if ($names->isEmpty()) {
            $product->tags()->detach();

            return;
        }

        $ids = $names->map(
            fn ($name) => Tag::firstOrCreate(['name' => $name], ['slug' => Str::slug($name)])->id
        );

        $product->tags()->sync($ids);
    }

    private function syncSpecs(Product $product, array $specs): void
    {
        $product->attributes()->delete();

        foreach (array_values($specs) as $i => $spec) {
            $product->attributes()->create([
                'attribute_key'   => trim($spec['key']),
                'attribute_value' => trim($spec['value']),
                'sort_order'      => $i,
            ]);
        }
    }

    private function syncFaqs(Product $product, array $faqs): void
    {
        $product->faqs()->delete();

        foreach (array_values($faqs) as $i => $faq) {
            $product->faqs()->create([
                'question'       => trim($faq['question']),
                'answer'         => trim($faq['answer']),
                'faq_library_id' => $faq['faq_library_id'] ?? null,
                'sort_order'     => $i,
            ]);
        }
    }

    /**
     * Delete removed images, add new ones, and set exactly one primary image.
     *
     * @param  array<int, UploadedFile>  $newImages
     * @return array<int, int>  Map of new-image index => media id
     */
    private function syncImages(Product $product, array $data, array $newImages): array
    {
        $deleteIds = array_map('intval', $data['delete_image_ids'] ?? []);

        if ($deleteIds) {
            foreach ($product->getMedia('images') as $media) {
                if (in_array((int) $media->id, $deleteIds, true)) {
                    $media->delete();
                }
            }
        }

        $newIds = [];
        foreach ($newImages as $index => $file) {
            $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg';

            $media = $product
                ->addMedia($file)
                ->usingName($product->name)
                ->usingFileName(Str::uuid() . '.' . $extension)
                ->toMediaCollection('images');

            $newIds[$index] = (int) $media->id;
        }

        // Fresh read so the primary flag logic sees additions and deletions.
        $product->unsetRelation('media');
        $media = $product->getMedia('images');

        $primaryId = null;
        $ref = $data['primary_image'] ?? null;
        if ($ref) {
            [$kind, $n] = explode(':', $ref);
            $primaryId = $kind === 'existing' ? (int) $n : ($newIds[(int) $n] ?? null);
        }

        if (! $primaryId || ! $media->contains('id', $primaryId)) {
            $flagged   = $media->first(fn ($m) => (bool) $m->getCustomProperty('is_primary', false));
            $primaryId = $flagged?->id ?? $media->first()?->id;
        }

        foreach ($media as $m) {
            $shouldBePrimary = (int) $m->id === (int) $primaryId;

            if ((bool) $m->getCustomProperty('is_primary', false) !== $shouldBePrimary) {
                $m->setCustomProperty('is_primary', $shouldBePrimary)->save();
            }
        }

        return $newIds;
    }

    /**
     * Make the product's variants match the submitted list exactly:
     * update existing (by id), create new, delete the ones no longer present.
     *
     * @param  array<int, int>  $newMediaIds
     */
    private function syncVariants(Product $product, array $variants, array $newMediaIds): void
    {
        $existing = $product->variants()->reorder()->get()->keyBy('id');
        $keepIds  = collect($variants)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();

        foreach ($existing as $id => $variant) {
            if (! in_array((int) $id, $keepIds, true)) {
                $variant->delete();
            }
        }

        $mediaIds = $product->getMedia('images')->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Explicit SKUs are reserved up front so auto-generated ones never collide with them.
        $reserved = collect($variants)->pluck('sku')->filter()->values()->all();

        foreach (array_values($variants) as $order => $v) {
            $id  = ! empty($v['id']) ? (int) $v['id'] : null;
            $sku = $v['sku'] !== '' ? $v['sku'] : $this->uniqueSku($product, $v['attribute_value'], $reserved, $id);
            $reserved[] = $sku;

            $payload = [
                'sku'              => $sku,
                'variant_title'    => trim((string) ($v['variant_title'] ?? '')) !== '' ? trim($v['variant_title']) : null,
                'attribute_name'   => trim($v['attribute_name']),
                'attribute_value'  => trim($v['attribute_value']),
                'price_adjustment' => $v['price_adjustment'],
                'price_override'   => isset($v['price_override']) && $v['price_override'] !== '' ? $v['price_override'] : null,
                'image_id'         => $this->resolveImageId($v['image_ref'] ?? null, $newMediaIds, $mediaIds),
                'track_stock'      => (bool) $v['track_stock'],
                'stock_quantity'   => (int) $v['stock_quantity'],
                'sort_order'       => $order,
            ];

            if ($id && $existing->has($id)) {
                $existing->get($id)->update($payload);
            } else {
                $product->variants()->create($payload);
            }
        }
    }

    /**
     * @param  array<int, int>  $newMediaIds
     * @param  array<int, int>  $mediaIds
     */
    private function resolveImageId(?string $ref, array $newMediaIds, array $mediaIds): ?int
    {
        if (! $ref) {
            return null;
        }

        [$kind, $n] = explode(':', $ref);

        $id = $kind === 'existing' ? (int) $n : ($newMediaIds[(int) $n] ?? null);

        return $id && in_array($id, $mediaIds, true) ? $id : null;
    }

    /**
     * Build a unique SKU such as P54-500GM; appends -2, -3 ... if taken.
     *
     * @param  array<int, string>  $reserved
     */
    private function uniqueSku(Product $product, string $value, array $reserved, ?int $ignoreId): string
    {
        $suffix = strtoupper(substr(
            preg_replace('/[^A-Za-z0-9]/', '', Str::ascii(trim($value))),
            0,
            20
        ));

        if ($suffix === '') {
            $suffix = 'V' . (count($reserved) + 1);
        }

        $base = 'P' . $product->id . '-' . $suffix;
        $sku  = $base;
        $n    = 2;

        while (
            in_array($sku, $reserved, true)
            || ProductVariant::where('sku', $sku)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()
        ) {
            $sku = $base . '-' . $n++;
        }

        return $sku;
    }
}
