<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tạo bảng đơn hàng (orders)
    public function up(): void
{
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->string('order_code')->unique(); // Mã đơn hàng duy nhất
        $table->string('customer_name');
        $table->string('phone', 20);
        $table->string('email')->nullable();
        $table->string('address');
        $table->text('note')->nullable();
        $table->decimal('shipping_fee', 12, 0)->default(0);
        $table->decimal('total_amount', 12, 0);
        $table->string('payment_method')->default('cod');    // Phương thức thanh toán: cod, bank, momo...
        $table->string('payment_status')->default('unpaid'); // Trạng thái thanh toán: unpaid, paid
        $table->string('status')->default('pending');        // Trạng thái đơn: pending, confirmed, shipping, completed, cancelled
        $table->timestamps();
    });
}

// Xóa bảng orders khi rollback
public function down(): void
{
    Schema::dropIfExists('orders');
}
};
