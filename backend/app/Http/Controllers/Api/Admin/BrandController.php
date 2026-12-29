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
    // Lấy danh sách thương hiệu cho trang quản trị (hỗ trợ tìm kiếm, lọc trạng thái và phân trang)
    public function index(Request $request): AnonymousResourceCollection
    {
        // Giới hạn số bản ghi mỗi trang trong khoảng [1, 100], mặc định là 12
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $query = Brand::query()
            ->orderBy('sort_order')
            ->orderBy('id');

        // Lọc theo từ khóa (tìm trong tên hoặc slug)
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        // Lọc theo trạng thái kích hoạt (0 hoặc 1)
        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', (int) $request->boolean('is_active'));
        }

        $brands = $query->paginate($perPage)->withQueryString();

        return BrandResource::collection($brands);
    }

    // GET /api/admin/brands/all
    // Lấy toàn bộ thương hiệu (không phân trang) phục vụ dropdown/select ở admin
    public function all(): AnonymousResourceCollection
    {
        $brands = Brand::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return BrandResource::collection($brands);
    }

    // GET /api/admin/brands/{brand} (id hoặc slug)
    // Xem chi tiết thương hiệu theo id hoặc slug
    public function show(string $identifier): BrandResource
    {
        $brand = Brand::query()
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new BrandResource($brand);
    }

    // POST /api/admin/brands
    // Tạo mới thương hiệu sau khi đã qua kiểm tra dữ liệu của BrandRequest
    public function store(BrandRequest $request): JsonResponse
    {
        $brand = Brand::create($request->validated());

        return (new BrandResource($brand->refresh()))
            ->additional(['message' => 'Thương hiệu đã được tạo thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT/PATCH /api/admin/brands/{brand}
    // Cập nhật thông tin thương hiệu
    public function update(BrandRequest $request, Brand $brand): BrandResource
    {
        $brand->update($request->validated());

        return (new BrandResource($brand))
            ->additional(['message' => 'Cập nhật thương hiệu thành công.']);
    }

    // DELETE /api/admin/brands/{brand}
    // Xóa mềm thương hiệu (chuyển vào thùng rác)
    public function destroy(Brand $brand): JsonResponse
    {
        // Không xóa thương hiệu nếu vẫn còn sản phẩm liên quan
        if (Schema::hasColumn('products', 'brand_id') && DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa thương hiệu vì nó có sản phẩm liên quan.'], 422);
        }

        $brand->delete();

        return response()->json(['message' => 'Thương hiệu đã được xóa thành công.']);
    }

    // GET /api/admin/brands/trashed
    // Lấy danh sách thương hiệu đã xóa mềm trong thùng rác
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
    // Khôi phục thương hiệu từ thùng rác
    public function restore(int $id): BrandResource
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        $brand->restore();

        return (new BrandResource($brand))
            ->additional(['message' => 'Khôi phục thương hiệu thành công.']);
    }

    // DELETE /api/admin/brands/{id}/force
    // Xóa vĩnh viễn thương hiệu khỏi cơ sở dữ liệu
    public function forceDelete(int $id): JsonResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);

        // Kiểm tra ràng buộc sản phẩm trước khi xóa vĩnh viễn
        if (Schema::hasColumn('products', 'brand_id') && DB::table('products')->where('brand_id', $brand->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa vĩnh viễn thương hiệu vì nó có sản phẩm liên quan.'], 422);
        }

        $brand->forceDelete();

        return response()->json(['message' => 'Thương hiệu đã được xóa vĩnh viễn.']);
    }
}
