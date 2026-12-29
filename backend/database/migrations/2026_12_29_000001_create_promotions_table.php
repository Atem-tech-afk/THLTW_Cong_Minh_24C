<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng mã khuyến mãi (promotions)
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('discount_type', 20)->default('percent'); // percent | fixed
            $table->decimal('discount_value', 12, 0);
            $table->decimal('min_order_value', 12, 0)->default(0);
            $table->decimal('max_discount', 12, 0)->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    // Xóa bảng promotions khi rollback
    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
