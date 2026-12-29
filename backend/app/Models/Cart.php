<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'session_id',
        'product_variant_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'product_variant_id' => 'integer',
            'quantity' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Đơn giá hiện tại của dòng giỏ hàng (cần eager-load variant.product).
     */
    public function unitPrice(): float
    {
        return $this->variant ? $this->variant->finalPrice() : 0.0;
    }

    /**
     * Thành tiền của dòng giỏ hàng.
     */
    public function lineSubtotal(): float
    {
        return $this->unitPrice() * $this->quantity;
    }
}
