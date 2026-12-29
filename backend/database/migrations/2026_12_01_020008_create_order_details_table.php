<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   // Tạo bảng chi tiết đơn hàng (order_details)
   public function up(): void
{
    Schema::create('order_details', function (Blueprint $table) {
        $table->id();
        $table->foreignId('order_id')->constrained()->cascadeOnDelete();
        $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
        $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
        $table->string('product_name');             // Lưu lại tên sản phẩm tại thời điểm đặt hàng
        $table->string('size', 20)->nullable();
        $table->string('color', 50)->nullable();
        $table->decimal('price', 12, 0);            // Đơn giá tại thời điểm đặt hàng
        $table->unsignedInteger('quantity');
        $table->timestamps();
    });
}

// Xóa bảng order_details khi rollback
public function down(): void
{
    Schema::dropIfExists('order_details');
}
};
