<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   // Tạo bảng trang tĩnh như Giới thiệu, Chính sách... (pages)
   public function up(): void
{
    Schema::create('pages', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->string('slug')->unique();
        $table->longText('content')->nullable();
        $table->boolean('is_active')->default(true); // Trạng thái hiển thị
        $table->timestamps();
    });
}

// Xóa bảng pages khi rollback
public function down(): void
{
    Schema::dropIfExists('pages');
}
};
