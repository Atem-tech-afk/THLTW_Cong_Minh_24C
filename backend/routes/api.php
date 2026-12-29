<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PromotionController;
use App\Http\Controllers\Api\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\Admin\PromotionController as AdminPromotionController;

// Route lấy thông tin người dùng hiện tại (yêu cầu xác thực Sanctum)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Mọi route trong file này tự có tiền tố /api
// --- API công khai cho Danh mục ---
Route::get('/categories/all', [CategoryController::class, 'all']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{identifier}', [CategoryController::class, 'show']);

// --- API công khai cho Thương hiệu ---
Route::get('/brands/all', [BrandController::class, 'all']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{identifier}', [BrandController::class, 'show']);

// --- API công khai cho Sản phẩm ---
Route::get('/products/all', [ProductController::class, 'all']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{identifier}', [ProductController::class, 'show']);

// --- API Xác thực & Tài khoản Thành viên (/api/auth) ---
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'user.type:customer'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/me', [AuthController::class, 'updateProfile']);
        Route::patch('/me', [AuthController::class, 'updateProfile']);
        Route::post('/password/otp', [AuthController::class, 'sendPasswordOtp']);
        Route::put('/password', [AuthController::class, 'changePassword']);
    });
});

// --- API Giỏ hàng & Kiểm tra mã khuyến mãi (Thành viên) ---
Route::middleware(['auth:sanctum', 'user.type:customer'])->group(function () {
    Route::prefix('cart')->group(function () {
        Route::get('/', [CartController::class, 'index']);
        Route::delete('/', [CartController::class, 'clear']);
        Route::post('/items', [CartController::class, 'store']);
        Route::put('/items/{id}', [CartController::class, 'update'])->whereNumber('id');
        Route::delete('/items/{id}', [CartController::class, 'destroy'])->whereNumber('id');
        Route::delete('/items', [CartController::class, 'destroyMany']);
    });

    Route::post('/promotions/check', [PromotionController::class, 'check']);

    Route::prefix('orders')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::post('/', [OrderController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/{orderCode}', [OrderController::class, 'show']);
        Route::patch('/{orderCode}/cancel', [OrderController::class, 'cancel']);
    });
});

// --- Nhóm API Quản trị (tiền tố /api/admin) ---
Route::prefix('admin')->group(function () {
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware(['auth:sanctum', 'user.type:admin'])->group(function () {
        // Tài khoản quản trị
        Route::post('/logout', [AdminAuthController::class, 'logout']);
        Route::get('/me', [AdminAuthController::class, 'me']);
        Route::post('/register', [AdminAuthController::class, 'register']);

        // Quản lý danh mục (thùng rác, khôi phục, xóa vĩnh viễn và CRUD)
        Route::get('categories/trashed', [AdminCategoryController::class, 'trashed']);
        Route::post('categories/{id}/restore', [AdminCategoryController::class, 'restore']);
        Route::delete('categories/{id}/force', [AdminCategoryController::class, 'forceDelete']);
        Route::apiResource('categories', AdminCategoryController::class);

        // Quản lý thương hiệu (thùng rác, khôi phục, xóa vĩnh viễn và CRUD)
        Route::get('brands/trashed', [AdminBrandController::class, 'trashed']);
        Route::post('brands/{id}/restore', [AdminBrandController::class, 'restore']);
        Route::delete('brands/{id}/force', [AdminBrandController::class, 'forceDelete']);
        Route::apiResource('brands', AdminBrandController::class);

        // Quản lý sản phẩm (thùng rác, khôi phục, xóa vĩnh viễn và CRUD)
        Route::get('products/trashed', [AdminProductController::class, 'trashed']);
        Route::post('products/{id}/restore', [AdminProductController::class, 'restore']);
        Route::delete('products/{id}/force', [AdminProductController::class, 'forceDelete']);
        Route::apiResource('products', AdminProductController::class);

        // Quản lý mã khuyến mãi
        Route::apiResource('promotions', AdminPromotionController::class);

        // Quản lý đơn hàng / hóa đơn
        Route::get('orders', [AdminOrderController::class, 'index']);
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->whereNumber('order');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->whereNumber('order');
        Route::patch('orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->whereNumber('order');
    });
});
