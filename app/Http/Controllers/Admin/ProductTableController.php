<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductTableRequest;
use App\Http\Resources\Admin\ProductRowResource;
use App\Models\Category;
use App\Models\Product;
use App\Services\Admin\ProductListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductTableController extends Controller
{
    private const WITH = ['category', 'images', 'media', 'variants'];

    public function __construct(private readonly ProductListQuery $query)
    {
    }

    /**
     * Page shell: Blade view that mounts the Vue table island.
     */
    public function index()
    {
        $user = auth()->user();

        return view('admin.products-v2', [
            'props' => [
                'categories' => Category::where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name']),
                'urls' => [
                    'data'           => route('admin.products-v2.data'),
                    'bulk'           => route('admin.products-v2.bulk'),
                    'toggleActive'   => route('admin.products-v2.toggle-active', '__ID__'),
                    'toggleFeatured' => route('admin.products-v2.toggle-featured', '__ID__'),
                    'destroy'        => route('admin.products-v2.destroy', '__ID__'),
                ],
                'can' => [
                    'edit' => $user->can('products.edit'),
                ],
            ],
        ]);
    }

    /**
     * Table data (server-side filter / sort / pagination).
     */
    public function data(ProductTableRequest $request): JsonResponse
    {
        $paginator = $this->query
            ->build($request->filters())
            ->with(self::WITH)
            ->paginate($request->perPage(), ['*'], 'page', $request->page());

        return response()->json([
            'data'   => ProductRowResource::collection($paginator->items())->resolve($request),
            'meta'   => [
                'total'    => $paginator->total(),
                'page'     => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
            ],
            'counts' => $this->query->counts(),
        ]);
    }

    public function toggleActive(Request $request, Product $product): JsonResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        return $this->rowResponse(
            $request,
            $product,
            '“' . $product->name . '” is now ' . ($product->is_active ? 'active.' : 'inactive.')
        );
    }

    public function toggleFeatured(Request $request, Product $product): JsonResponse
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        return $this->rowResponse(
            $request,
            $product,
            '“' . $product->name . '” ' . ($product->is_featured ? 'marked as featured.' : 'removed from featured.')
        );
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['message' => 'Product deleted successfully.']);
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate', 'draft', 'feature', 'unfeature', 'delete'])],
            'ids'    => ['required', 'array', 'min:1', 'max:200'],
            'ids.*'  => ['integer', 'distinct'],
        ]);

        $query = Product::whereIn('id', $data['ids']);

        $affected = match ($data['action']) {
            'activate'   => $query->update(['is_active' => true]),
            'deactivate' => $query->update(['is_active' => false]),
            'draft'      => $query->update(['status' => 'draft']),
            'feature'    => $query->update(['is_featured' => true]),
            'unfeature'  => $query->update(['is_featured' => false]),
            'delete'     => $query->delete(),
        };

        return response()->json([
            'message'  => 'Bulk action applied.',
            'affected' => (int) $affected,
        ]);
    }

    private function rowResponse(Request $request, Product $product, string $message): JsonResponse
    {
        $product->loadMissing(self::WITH);

        return response()->json([
            'message' => $message,
            'data'    => (new ProductRowResource($product))->resolve($request),
        ]);
    }
}
