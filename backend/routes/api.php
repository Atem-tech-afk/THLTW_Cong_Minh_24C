<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Mọi route trong file này tự có tiền tố /api
Route::get('/categories/all', [CategoryController::class, 'all']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{identifier}', [CategoryController::class, 'show']);

Route::get('/brands/all', [BrandController::class, 'all']);
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/{identifier}', [BrandController::class, 'show']);

Route::get('/products/all', [ProductController::class, 'all']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{identifier}', [ProductController::class, 'show']);
//Admin
Route::prefix('admin')->group(function () {
    Route::apiResource('categories', AdminCategoryController::class);
    Route::apiResource('brands', AdminBrandController::class);
    Route::apiResource('products', AdminProductController::class);
});
