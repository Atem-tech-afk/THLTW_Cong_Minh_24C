<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use App\Http\Requests\CategoryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;


class CategoryController extends Controller
{
    // GET /api/admin/categories?per_page=12&page=1&search=...&is_active=1
    // Lấy danh sách danh mục cho trang quản trị (hỗ trợ tìm kiếm, lọc trạng thái/danh mục cha và phân trang)
    public function index(Request $request): AnonymousResourceCollection
    {
        // Giới hạn số bản ghi mỗi trang trong khoảng [1, 100], mặc định là 12
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $query = Category::query()
            ->with([
                'parent',
                'children' => fn($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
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

        // Lọc theo danh mục cha ('null' hoặc rỗng => lấy danh mục gốc)
        if ($request->has('parent_id')) {
            $parentId = $request->query('parent_id');
            if ($parentId === 'null' || $parentId === '') {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', (int) $parentId);
            }
        }

        $categories = $query->paginate($perPage)->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET /api/admin/categories/all
    // Lấy toàn bộ danh mục (không phân trang) phục vụ dropdown/select ở admin
    public function all(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }

    // GET /api/admin/categories/{category} (id hoặc slug)
    // Xem chi tiết danh mục theo id hoặc slug (kèm cha và các danh mục con)
    public function show(string $identifier): CategoryResource
    {
        $category = Category::query()
            ->with([
                'parent',
                'children' => fn($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new CategoryResource($category);
    }

    // POST /api/admin/categories
    // Tạo mới danh mục sau khi đã qua kiểm tra dữ liệu của CategoryRequest
    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return (new CategoryResource($category->refresh()->load('parent')))
            ->additional(['message' => 'Danh mục đã được tạo thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    // PUT/PATCH /api/admin/categories/{category}
    // Cập nhật thông tin danh mục
    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return (new CategoryResource($category->load(['parent', 'children'])))
            ->additional(['message' => 'Cập nhật danh mục thành công.']);
    }

    // DELETE /api/admin/categories/{category}
    // Xóa mềm danh mục (chuyển vào thùng rác)
    public function destroy(Category $category): JsonResponse
    {
        // Không xóa danh mục có danh mục con
        if ($category->children()->exists()) {
            return response()->json(['message' => 'Không thể xóa danh mục vì nó có danh mục con.'], 422);
        }
        // Không xóa danh mục có sản phẩm (kiểm tra nhanh bằng query builder)
        if (DB::table('products')->where('category_id', $category->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa danh mục vì nó có sản phẩm liên quan.'], 422);
        }
        $category->delete();

        return response()->json(['message' => 'Danh mục đã được xóa thành công.']);
    }

    // GET /api/admin/categories/trashed
    // Lấy danh sách danh mục đã xóa mềm trong thùng rác
    public function trashed(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $categories = Category::onlyTrashed()
            ->with('parent')
            ->orderByDesc('deleted_at')
            ->paginate($perPage)
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    // POST /api/admin/categories/{id}/restore
    // Khôi phục danh mục từ thùng rác
    public function restore(int $id): CategoryResource
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        $category->restore();

        return (new CategoryResource($category->load('parent')))
            ->additional(['message' => 'Khôi phục danh mục thành công.']);
    }

    // DELETE /api/admin/categories/{id}/force
    // Xóa vĩnh viễn danh mục khỏi cơ sở dữ liệu
    public function forceDelete(int $id): JsonResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);

        // Kiểm tra còn danh mục con (kể cả đã xóa mềm) hay không
        if ($category->children()->withTrashed()->exists()) {
            return response()->json(['message' => 'Không thể xóa vĩnh viễn danh mục vì nó có danh mục con.'], 422);
        }

        // Kiểm tra còn sản phẩm liên quan hay không
        if (DB::table('products')->where('category_id', $category->id)->exists()) {
            return response()->json(['message' => 'Không thể xóa vĩnh viễn danh mục vì nó có sản phẩm liên quan.'], 422);
        }

        $category->forceDelete();

        return response()->json(['message' => 'Danh mục đã được xóa vĩnh viễn.']);
    }

}
