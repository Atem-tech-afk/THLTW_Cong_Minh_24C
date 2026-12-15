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
    Route::get('categories/trashed', [AdminCategoryController::class, 'trashed']);
    Route::post('categories/{id}/restore', [AdminCategoryController::class, 'restore']);
    Route::delete('categories/{id}/force', [AdminCategoryController::class, 'forceDelete']);
    Route::apiResource('categories', AdminCategoryController::class);


    Route::get('brands/trashed', [AdminBrandController::class, 'trashed']);
    Route::post('brands/{id}/restore', [AdminBrandController::class, 'restore']);
    Route::delete('brands/{id}/force', [AdminBrandController::class, 'forceDelete']);
    Route::apiResource('brands', AdminBrandController::class);

    
    Route::get('products/trashed', [AdminProductController::class, 'trashed']);
    Route::post('products/{id}/restore', [AdminProductController::class, 'restore']);
    Route::delete('products/{id}/force', [AdminProductController::class, 'forceDelete']);
    Route::apiResource('products', AdminProductController::class);
});
