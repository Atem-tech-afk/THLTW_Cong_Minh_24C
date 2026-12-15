<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BrandRequest;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BrandController extends Controller
{
    // GET /api/admin/brands?per_page=12&page=1&search=...&is_active=1
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $query = Brand::query()
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', (int) $request->boolean('is_active'));
        }

        $brands = $query->paginate($perPage)->withQueryString();

        return BrandResource::collection($brands);
    }

    // GET /api/admin/brands/all
    public function all(): AnonymousResourceCollection
    {
        $brands = Brand::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return BrandResource::collection($brands);
    }

    // GET /api/admin/brands/{brand} (id hoặc slug)
    public function show(string $identifier): BrandResource
    {
        $brand = Brand::query()
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new BrandResource($brand);
    }

    // POST /api/admin/brands
    public function store(BrandRequest $request): JsonResponse
    {
        $brand = Brand::create($request->validated());

        return (new BrandResource($brand->refresh()))
            ->additional(['message' => 'Thương hiệu đã được tạo thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT/PATCH /api/admin/brands/{brand}
    public function update(BrandRequest $request, Brand $brand): BrandResource
    {
        $brand->update($request->validated());

        return (new BrandResource($brand))
            ->additional(['message' => 'Cập nhật thương hiệu thành công.']);
    }

    // DELETE /api/admin/brands/{brand}
    public function destroy(Brand $brand): JsonResponse
    {
        // Không xóa thương hiệu nếu có sản phẩm liên quan
        if (Schema::hasColumn('products', 'brand_id') && DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa thương hiệu vì nó có sản phẩm liên quan.'], 422);
        }

        $brand->delete();

        return response()->json(['message' => 'Thương hiệu đã được xóa thành công.']);
    }

    // GET /api/admin/brands/trashed
    public function trashed(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $brands = Brand::onlyTrashed()
            ->orderByDesc('deleted_at')
            ->paginate($perPage)
            ->withQueryString();

        return BrandResource::collection($brands);
    }

    // POST /api/admin/brands/{id}/restore
    public function restore(int $id): BrandResource
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        $brand->restore();

        return (new BrandResource($brand))
            ->additional(['message' => 'Khôi phục thương hiệu thành công.']);
    }

    // DELETE /api/admin/brands/{id}/force
    public function forceDelete(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);

        if (Schema::hasColumn('products', 'brand_id') && DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa vĩnh viễn thương hiệu vì nó có sản phẩm liên quan.'], 422);
        }

        $brand->forceDelete();

        return response()->json(['message' => 'Thương hiệu đã được xóa vĩnh viễn.']);
    }
}
