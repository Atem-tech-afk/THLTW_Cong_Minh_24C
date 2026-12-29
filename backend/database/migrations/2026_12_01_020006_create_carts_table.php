<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng giỏ hàng (carts)
    public function up(): void
{
    Schema::create('carts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete(); // Người dùng đã đăng nhập
        $table->string('session_id')->nullable()->index();                           // Giỏ hàng của khách chưa đăng nhập
        $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
        $table->unsignedInteger('quantity')->default(1);
        $table->timestamps();
    });
}

// Xóa bảng carts khi rollback
public function down(): void
{
    Schema::dropIfExists('carts');
}
};
