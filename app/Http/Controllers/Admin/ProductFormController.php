<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductFormRequest;
use App\Models\Category;
use App\Models\FaqLibrary;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Admin\ProductSaver;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProductFormController extends Controller
{
    public function create()
    {
        return $this->page(new Product());
    }

    public function edit(Product $product)
    {
        return $this->page($product);
    }

    public function store(ProductFormRequest $request, ProductSaver $saver): JsonResponse
    {
        $this->persist($request, $saver, new Product());

        session()->flash('success', 'Product created successfully!');

        return response()->json([
            'message'  => 'Product created successfully!',
            'redirect' => route('admin.products-v2'),
        ]);
    }

    public function update(ProductFormRequest $request, Product $product, ProductSaver $saver): JsonResponse
    {
        $this->persist($request, $saver, $product);

        session()->flash('success', 'Product updated!');

        return response()->json([
            'message'  => 'Product updated!',
            'redirect' => route('admin.products-v2'),
        ]);
    }

    /**
     * Live SKU availability check used by the variant dialog.
     */
    public function checkSku(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sku'        => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-_\.]*$/'],
            'variant_id' => ['nullable', 'integer'],
            'product_id' => ['nullable', 'integer'],
        ]);

        $sku = strtoupper(trim($data['sku']));

        $existing = ProductVariant::with('product:id,name')
            ->where('sku', $sku)
            ->when(! empty($data['variant_id']), fn ($q) => $q->where('id', '!=', $data['variant_id']))
            ->first();

        if (! $existing) {
            return response()->json(['ok' => true]);
        }

        $owner = ((int) $existing->product_id === (int) ($data['product_id'] ?? 0))
            ? 'another variant of this product'
            : 'the product "' . ($existing->product->name ?? ('#' . $existing->product_id)) . '"';

        return response()->json([
            'ok'      => false,
            'message' => "The SKU \"{$sku}\" is already used by {$owner}. SKUs must be unique across all products.",
        ]);
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    private function persist(ProductFormRequest $request, ProductSaver $saver, Product $product): Product
    {
        try {
            return $saver->save(
                $product,
                $request->validated(),
                array_values((array) $request->file('new_images', []))
            );
        } catch (UniqueConstraintViolationException $e) {
            report($e);

            throw ValidationException::withMessages([
                'payload' => 'A slug or SKU was just taken by another save. Please review them and try again.',
            ]);
        }
    }

    private function page(Product $product)
    {
        $isEdit = $product->exists;

        if ($isEdit) {
            $product->load(['tags', 'attributes', 'faqs', 'categories', 'variants']);
        }

        return view('admin.product-form-v2', [
            'isEdit' => $isEdit,
            'props'  => [
                'state'      => $isEdit ? $this->stateFor($product) : $this->blankState(),
                'categories' => $this->categoryTree(),
                'faqLibrary' => FaqLibrary::orderBy('question')->get(['id', 'question', 'answer']),
                'images'     => $isEdit ? $this->imagesFor($product) : [],
                'isEdit'     => $isEdit,
                'productId'  => $isEdit ? $product->id : null,
                'urls'       => [
                    'save'     => $isEdit
                        ? route('admin.products-v2.update', $product)
                        : route('admin.products-v2.store'),
                    'checkSku' => route('admin.products-v2.check-sku'),
                    'back'     => route('admin.products-v2'),
                ],
            ],
        ]);
    }

    private function blankState(): array
    {
        return [
            'name' => '', 'slug' => '',
            // New products start as drafts so nothing goes live by accident.
            'status' => 'draft',
            'category_id' => null, 'category_ids' => [],
            'short_description' => '', 'description' => '',
            'base_price' => null, 'discount_price' => null, 'flash_price' => null,
            'is_active' => true, 'is_featured' => false, 'has_landing_page' => false,
            'is_free_shipping' => false, 'is_flash_sale' => false,
            'flash_starts_at' => null, 'flash_ends_at' => null,
            'track_stock' => true, 'stock_quantity' => 0, 'low_stock_threshold' => 5,
            'weight_grams' => null,
            'meta_title' => '', 'meta_description' => '', 'meta_keywords' => '',
            'tags' => [], 'specs' => [], 'faqs' => [], 'variants' => [],
        ];
    }

    private function stateFor(Product $product): array
    {
        $mediaIds = $product->getMedia('images')->pluck('id')->map(fn ($id) => (int) $id)->all();

        return [
            'name'        => $product->name,
            'slug'        => $product->slug,
            'status'      => $product->status ?: 'draft',
            'category_id' => $product->category_id ? (int) $product->category_id : null,
            'category_ids' => $product->categories->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            'short_description' => $product->short_description ?? '',
            'description'       => $product->description ?? '',

            'base_price'     => $product->base_price !== null ? (float) $product->base_price : null,
            'discount_price' => $product->discount_price !== null ? (float) $product->discount_price : null,
            'flash_price'    => $product->flash_price !== null ? (float) $product->flash_price : null,

            'is_active'        => (bool) $product->is_active,
            'is_featured'      => (bool) $product->is_featured,
            'has_landing_page' => (bool) $product->has_landing_page,
            'is_free_shipping' => (bool) $product->is_free_shipping,
            'is_flash_sale'    => (bool) $product->is_flash_sale,
            'flash_starts_at'  => $product->flash_starts_at?->format('Y-m-d\TH:i'),
            'flash_ends_at'    => $product->flash_ends_at?->format('Y-m-d\TH:i'),

            'track_stock'         => (bool) $product->track_stock,
            'stock_quantity'      => (int) $product->stock_quantity,
            'low_stock_threshold' => (int) $product->low_stock_threshold,
            'weight_grams'        => $product->weight_grams !== null ? (int) $product->weight_grams : null,

            'meta_title'       => $product->meta_title ?? '',
            'meta_description' => $product->meta_description ?? '',
            'meta_keywords'    => $product->meta_keywords ?? '',

            'tags'  => $product->tags->pluck('name')->values()->all(),
            'specs' => $product->attributes->map(fn ($a) => [
                'key'   => $a->attribute_key,
                'value' => $a->attribute_value,
            ])->values()->all(),
            'faqs' => $product->faqs->map(fn ($f) => [
                'question'       => $f->question,
                'answer'         => $f->answer,
                'faq_library_id' => $f->faq_library_id,
            ])->values()->all(),
            'variants' => $product->variants->map(fn ($v) => [
                'id'               => $v->id,
                'sku'              => $v->sku,
                'variant_title'    => $v->variant_title ?? '',
                'attribute_name'   => $v->attribute_name,
                'attribute_value'  => $v->attribute_value,
                'price_adjustment' => (float) $v->price_adjustment,
                'price_override'   => $v->price_override !== null ? (float) $v->price_override : null,
                'image_ref'        => ($v->image_id && in_array((int) $v->image_id, $mediaIds, true))
                    ? 'existing:' . $v->image_id
                    : null,
                'track_stock'      => (bool) $v->track_stock,
                'stock_quantity'   => (int) $v->stock_quantity,
            ])->values()->all(),
        ];
    }

    private function imagesFor(Product $product): array
    {
        return $product->getMedia('images')->map(fn ($m) => [
            'id'         => $m->id,
            'url'        => $m->getUrl(),
            'thumb'      => $m->getUrl('thumb'),
            'is_primary' => (bool) $m->getCustomProperty('is_primary', false),
        ])->values()->all();
    }

    /**
     * Active categories flattened parent -> children, with a depth marker.
     */
    private function categoryTree(): array
    {
        $all     = Category::where('is_active', true)->orderBy('name')->get();
        $parents = $all->whereNull('parent_id');
        $tree    = collect();

        foreach ($parents as $parent) {
            $tree->push(['id' => $parent->id, 'name' => $parent->name, 'depth' => 0, 'is_parent' => true]);

            foreach ($all->where('parent_id', $parent->id) as $child) {
                $tree->push(['id' => $child->id, 'name' => $child->name, 'depth' => 1, 'is_parent' => false]);
            }
        }

        // Categories whose parent is inactive/missing are shown as top-level, not hidden.
        $seen = $tree->pluck('id');
        foreach ($all->reject(fn ($c) => $seen->contains($c->id)) as $orphan) {
            $tree->push(['id' => $orphan->id, 'name' => $orphan->name, 'depth' => 0, 'is_parent' => true]);
        }

        return $tree->values()->all();
    }
}
