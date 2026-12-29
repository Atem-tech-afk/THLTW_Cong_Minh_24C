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
    // Lấy danh sách sản phẩm đang hoạt động (kèm thông tin danh mục) có phân trang
    public function index(Request $request): AnonymousResourceCollection
    {
        // Giới hạn số bản ghi mỗi trang trong khoảng [1, 100], mặc định là 12
        $perPage = (int) $request->query('per_page', 12);
        if ($perPage < 1) {
            $perPage = 12;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        // Sắp xếp sản phẩm mới nhất lên đầu
        $products = Product::active()
            ->with('category')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    // GET /api/products/all
    // Lấy toàn bộ sản phẩm đang hoạt động (không phân trang)
    public function all(): AnonymousResourceCollection
    {
        $products = Product::active()
            ->with('category')
            ->orderByDesc('id')
            ->get();

        return ProductResource::collection($products);
    }

    // GET /api/products/{identifier} (id hoặc slug)
    // Xem chi tiết một sản phẩm đang hoạt động theo id hoặc slug
    public function show(string $identifier): ProductResource
    {
        // Nếu chuỗi toàn chữ số thì tìm theo id, ngược lại tìm theo slug
        $product = Product::active()
            ->with('category')
            ->where(ctype_digit($identifier) ? 'id' : 'slug', $identifier)
            ->firstOrFail();

        return new ProductResource($product);
    }
}
