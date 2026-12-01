<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('product_variants', function (Blueprint $table) {
        $table->id();
        $table->foreignId('product_id')->constrained()->cascadeOnDelete();
        $table->string('sku')->unique();
        $table->string('size', 20);
        $table->string('color', 50);
        $table->decimal('price', 12, 0)->nullable(); // null = dùng giá của products
        $table->boolean('is_active')->default(true);
        $table->timestamps();

        $table->unique(['product_id', 'size', 'color']);
    });
}

public function down(): void
{
    Schema::dropIfExists('product_variants');
}
};
