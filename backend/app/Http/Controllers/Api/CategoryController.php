<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;


class CategoryController extends Controller
{
    // GET /api/categories?per_page=12&page=1
    // Lấy danh sách danh mục cha đang hoạt động (kèm danh mục con) có phân trang
    public function index(Request $request): AnonymousResourceCollection
    {
        // Giới hạn số bản ghi mỗi trang trong khoảng [1, 100], mặc định là 12
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $categories = Category::active()        // (1) Lọc theo scope active của Model
            ->whereNull('parent_id')            // (2) Chỉ lấy danh mục gốc (cha)
            ->with(['children' => fn($q) => $q->active()->orderBy('sort_order')->orderBy('id')])  // Tải kèm danh mục con đang hoạt động
            ->orderBy('sort_order')             // Sắp xếp theo thứ tự ưu tiên rồi đến id
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/all
    // Lấy toàn bộ danh mục đang hoạt động (không phân trang)
    public function all(): AnonymousResourceCollection
    {
        $categories = Category::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/{identifier} (id hoặc slug)
    // Xem chi tiết một danh mục đang hoạt động (kèm danh mục con) theo id hoặc slug
    public function show(string $identifier): CategoryResource
    {
        // Nếu chuỗi toàn chữ số thì tìm theo id, ngược lại tìm theo slug
        $category = Category::active()
            ->with(['children' => fn($q) => $q->active()->orderBy('sort_order')->orderBy('id')])
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new CategoryResource($category);
    }
}
