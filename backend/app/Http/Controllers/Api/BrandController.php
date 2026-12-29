<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BrandController extends Controller
{
    // GET /api/brands?per_page=12&page=1
    // Lấy danh sách thương hiệu đang hoạt động có phân trang
    public function index(Request $request): AnonymousResourceCollection
    {
        // Giới hạn số bản ghi mỗi trang trong khoảng [1, 100], mặc định là 12
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        // Lọc thương hiệu đang kích hoạt, sắp xếp theo sort_order và giữ nguyên query string khi phân trang
        $brands = Brand::active()
            ->orderBy('sort_order')
            ->paginate($perPage)
            ->withQueryString();

        return BrandResource::collection($brands);
    }

    // GET /api/brands/all
    // Lấy toàn bộ thương hiệu đang hoạt động (không phân trang)
    public function all(): AnonymousResourceCollection
    {
        $brands = Brand::active()
            ->orderBy('sort_order')
            ->get();

        return BrandResource::collection($brands);
    }

    // GET /api/brands/{identifier} (id hoặc slug)
    // Xem chi tiết một thương hiệu đang hoạt động theo id hoặc slug
    public function show(string $identifier): BrandResource
    {
        // Nếu chuỗi toàn chữ số thì tìm theo id, ngược lại tìm theo slug
        $brand = Brand::active()
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new BrandResource($brand);
    }
}
