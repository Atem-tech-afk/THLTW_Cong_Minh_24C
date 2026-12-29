<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   // Tạo bảng hình ảnh sản phẩm (product_images)
   public function up(): void
{
    Schema::create('product_images', function (Blueprint $table) {
        $table->id();
        $table->foreignId('product_id')->constrained()->cascadeOnDelete(); // Thuộc sản phẩm nào
        $table->string('image_path');
        $table->boolean('is_primary')->default(false);                     // Ảnh chính của sản phẩm
        $table->unsignedInteger('sort_order')->default(0);                 // Thứ tự sắp xếp ảnh
        $table->timestamps();
    });
}

// Xóa bảng product_images khi rollback
public function down(): void
{
    Schema::dropIfExists('product_images');
}
};
