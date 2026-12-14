<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    // GET /api/products?per_page=12&page=1
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $products = Product::active()
            ->with('category')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    // GET /api/products/all
    public function all(): AnonymousResourceCollection
    {
        $products = Product::active()
            ->with('category')
            ->orderByDesc('id')
            ->get();

        return ProductResource::collection($products);
    }

    // GET /api/products/{identifier} (id hoặc slug)
    public function show(string $identifier): ProductResource
    {
        $product = Product::active()
            ->with('category')
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
