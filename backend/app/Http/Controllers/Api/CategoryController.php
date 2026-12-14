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
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $categories = Category::active()        // (1) scope của Model
            ->whereNull('parent_id')            // (2) danh mục gốc
            ->with(['children' => fn($q) => $q->active()->orderBy('sort_order')->orderBy('id')])  // (1)
            ->orderBy('sort_order')             // (2) sắp xếp
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/all
    public function all(): AnonymousResourceCollection
    {
        $categories = Category::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/{identifier} (id hoặc slug)
    public function show(string $identifier): CategoryResource
    {
        $category = Category::active()
            ->with(['children' => fn($q) => $q->active()->orderBy('sort_order')->orderBy('id')])
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new CategoryResource($category);
    }

}
