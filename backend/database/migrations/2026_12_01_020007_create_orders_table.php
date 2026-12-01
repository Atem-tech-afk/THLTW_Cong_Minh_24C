<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->string('order_code')->unique();
        $table->string('customer_name');
        $table->string('phone', 20);
        $table->string('email')->nullable();
        $table->string('address');
        $table->text('note')->nullable();
        $table->decimal('shipping_fee', 12, 0)->default(0);
        $table->decimal('total_amount', 12, 0);
        $table->string('payment_method')->default('cod'); // cod, bank, momo...
        $table->string('payment_status')->default('unpaid'); // unpaid, paid
        $table->string('status')->default('pending'); // pending, confirmed, shipping, completed, cancelled
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('orders');
}
};
