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
        $categories = Category::active()        // (1) scope của Model
            ->whereNull('parent_id')            // (2) danh mục gốc
            ->with(['children' => fn ($q) => $q->active()])  // (1)
            ->orderBy('sort_order')             // (2) sắp xếp
            ->paginate($this->resolvePerPage($request))
            ->withQueryString();

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/all
    public function all(): AnonymousResourceCollection
    {
        $categories = Category::active()
            ->orderBy('sort_order')
            ->get();

        return CategoryResource::collection($categories);
    }

    // GET /api/categories/{identifier} (id hoặc slug)
    public function show(string $identifier): CategoryResource
    {
        $category = Category::active()
            ->with(['children' => fn ($q) => $q->active()])
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new CategoryResource($category);
    }
}
