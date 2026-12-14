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
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $brands = Brand::active()
            ->orderBy('sort_order')
            ->paginate($perPage)
            ->withQueryString();

        return BrandResource::collection($brands);
    }

    // GET /api/brands/all
    public function all(): AnonymousResourceCollection
    {
        $brands = Brand::active()
            ->orderBy('sort_order')
            ->get();

        return BrandResource::collection($brands);
    }

    // GET /api/brands/{identifier} (id hoặc slug)
    public function show(string $identifier): BrandResource
    {
        $brand = Brand::active()
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new BrandResource($brand);
    }
}
