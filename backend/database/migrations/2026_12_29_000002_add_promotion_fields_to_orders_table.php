<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bổ sung các cột tạm tính, mã khuyến mãi và giảm giá vào bảng orders
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal', 12, 0)->default(0)->after('note');
            $table->foreignId('promotion_id')->nullable()->after('subtotal')->constrained('promotions')->nullOnDelete();
            $table->decimal('discount', 12, 0)->default(0)->after('promotion_id');
        });
    }

    // Xóa các cột đã thêm khi rollback
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promotion_id');
            $table->dropColumn(['subtotal', 'discount']);
        });
    }
};
