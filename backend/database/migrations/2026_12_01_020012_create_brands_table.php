<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng thương hiệu sản phẩm (brands)
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0); // Thứ tự hiển thị
            $table->boolean('is_active')->default(true);      // Trạng thái kích hoạt
            $table->timestamps();
        });
    }

    // Xóa bảng brands khi rollback
    public function down(): void
    {
        Schema::dropIfExists('brands');
    }
};
