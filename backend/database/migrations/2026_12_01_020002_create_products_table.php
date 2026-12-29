<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng sản phẩm (products)
    public function up(): void
{
    Schema::create('products', function (Blueprint $table) {
        $table->id();
        $table->foreignId('category_id')->constrained()->cascadeOnDelete(); // Khóa ngoại tới bảng categories
        $table->string('name');
        $table->string('slug')->unique();
        $table->string('sku')->unique();                                   // Mã SKU duy nhất của sản phẩm
        $table->string('thumbnail')->nullable();
        $table->text('short_description')->nullable();
        $table->longText('description')->nullable();
        $table->decimal('price', 12, 0);                                   // Giá gốc
        $table->decimal('sale_price', 12, 0)->nullable();                  // Giá khuyến mãi
        $table->boolean('is_featured')->default(false);                    // Sản phẩm nổi bật
        $table->boolean('is_active')->default(true);                       // Trạng thái hiển thị
        $table->timestamps();
    });
}

    // Xóa bảng products khi rollback
    public function down(): void
{
    Schema::dropIfExists('products');
}
};
