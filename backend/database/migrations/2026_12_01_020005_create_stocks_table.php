<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng tồn kho cho từng biến thể sản phẩm (stocks)
    public function up(): void
{
    Schema::create('stocks', function (Blueprint $table) {
        $table->id();
        $table->foreignId('product_variant_id')->unique()->constrained()->cascadeOnDelete();
        $table->unsignedInteger('quantity')->default(0); // Số lượng tồn kho hiện tại
        $table->timestamps();
    });
}

// Xóa bảng stocks khi rollback
public function down(): void
{
    Schema::dropIfExists('stocks');
}
};
