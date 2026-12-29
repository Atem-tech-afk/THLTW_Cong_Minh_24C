<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promotion extends Model
{
    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'min_order_value',
        'max_discount',
        'quantity',
        'used_count',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'float',
            'min_order_value' => 'float',
            'max_discount' => 'float',
            'quantity' => 'integer',
            'used_count' => 'integer',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Trả về null nếu mã hợp lệ, ngược lại trả về thông báo lỗi.
     */
    public function invalidReason(float $subtotal): ?string
    {
        $now = now();

        return match (true) {
            ! $this->is_active => 'Mã khuyến mãi đã ngừng áp dụng.',
            $now->lt($this->start_date) => 'Mã khuyến mãi chưa đến thời gian áp dụng.',
            $now->gt($this->end_date) => 'Mã khuyến mãi đã hết hạn.',
            $this->quantity !== null && $this->used_count >= $this->quantity => 'Mã khuyến mãi đã hết lượt sử dụng.',
            $subtotal < (float) $this->min_order_value => 'Đơn hàng từ '.number_format((float) $this->min_order_value, 0, ',', '.').'đ mới được dùng mã này.',
            default => null,
        };
    }

    /**
     * Tính số tiền được giảm cho tạm tính $subtotal.
     */
    public function discountFor(float $subtotal): float
    {
        $discount = $this->discount_type === 'percent'
            ? $subtotal * (float) $this->discount_value / 100
            : (float) $this->discount_value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $subtotal));
    }
}
