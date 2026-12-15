<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    // GET /api/admin/products?per_page=12&page=1&search=...&category_id=...&is_active=1&is_featured=1
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $query = Product::query()
            ->with('category')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', (int) $request->boolean('is_active'));
        }

        if ($request->has('is_featured') && $request->query('is_featured') !== '') {
            $query->where('is_featured', $request->boolean('is_featured'));
        }

        $products = $query->paginate($perPage)->withQueryString();

        return ProductResource::collection($products);
    }

    // GET /api/admin/products/all
    public function all(): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with('category')
            ->orderByDesc('id')
            ->get();

        return ProductResource::collection($products);
    }

    // GET /api/admin/products/{product} (id hoặc slug)
    public function show(string $identifier): ProductResource
    {
        $product = Product::query()
            ->with('category')
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new ProductResource($product);
    }

    // POST /api/admin/products
    public function store(ProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product->refresh()->load('category')))
            ->additional(['message' => 'Sản phẩm đã được tạo thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT/PATCH /api/admin/products/{product}
    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return (new ProductResource($product->load('category')))
            ->additional(['message' => 'Cập nhật sản phẩm thành công.']);
    }

    // DELETE /api/admin/products/{product}
    public function destroy(Product $product): JsonResponse
    {
        // Không xóa sản phẩm nếu đã có trong chi tiết đơn hàng
        if (Schema::hasTable('order_details') && DB::table('order_details')->where('product_id', $product->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa sản phẩm vì đã có đơn hàng liên quan.'], 422);
        }

        $product->delete();

        return response()->json(['message' => 'Sản phẩm đã được xóa thành công.']);
    }

    // GET /api/admin/products/trashed
    public function trashed(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $products = Product::onlyTrashed()
            ->with('category')
            ->orderByDesc('deleted_at')
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    // POST /api/admin/products/{id}/restore
    public function restore(int $id): ProductResource
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return (new ProductResource($product->load('category')))
            ->additional(['message' => 'Khôi phục sản phẩm thành công.']);
    }

    // DELETE /api/admin/products/{id}/force
    public function forceDelete(int $id): JsonResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        if (Schema::hasTable('order_details') && DB::table('order_details')->where('product_id', $product->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa vĩnh viễn sản phẩm vì đã có đơn hàng liên quan.'], 422);
        }

        $product->forceDelete();

        return response()->json(['message' => 'Sản phẩm đã được xóa vĩnh viễn.']);
    }
}
