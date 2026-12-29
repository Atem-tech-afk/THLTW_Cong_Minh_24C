<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const PENDING = 'pending';
    public const CONFIRMED = 'confirmed';
    public const SHIPPING = 'shipping';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::PENDING => 'Chờ xác nhận',
        self::CONFIRMED => 'Đã xác nhận',
        self::SHIPPING => 'Đang giao',
        self::COMPLETED => 'Hoàn tất',
        self::CANCELLED => 'Đã hủy',
    ];

    public const NEXT_STATUSES = [
        self::PENDING => [self::CONFIRMED, self::CANCELLED],
        self::CONFIRMED => [self::SHIPPING, self::CANCELLED],
        self::SHIPPING => [self::COMPLETED, self::CANCELLED],
        self::COMPLETED => [],
        self::CANCELLED => [],
    ];

    public const PAYMENT_METHODS = [
        'cod' => 'Thanh toán khi nhận hàng',
    ];

    protected $fillable = [
        'user_id',
        'order_code',
        'customer_name',
        'phone',
        'email',
        'address',
        'note',
        'subtotal',
        'promotion_id',
        'discount',
        'shipping_fee',
        'total_amount',
        'payment_method',
        'payment_status',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'promotion_id' => 'integer',
            'subtotal' => 'float',
            'discount' => 'float',
            'shipping_fee' => 'float',
            'total_amount' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Không xác định';
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::NEXT_STATUSES[$this->status] ?? [], true);
    }

    /**
     * Tính phí vận chuyển dựa trên tạm tính từ config/shop.php.
     */
    public static function shippingFeeFor(float $subtotal): float
    {
        return $subtotal >= config('shop.free_shipping_from') ? 0.0 : (float) config('shop.shipping_fee');
    }

    /**
     * Sinh mã đơn hàng duy nhất theo ngày: DH + yymmdd + 4 số.
     */
    public static function generateCode(): string
    {
        $prefix = 'DH'.now()->format('ymd');
        $last = static::where('order_code', 'like', $prefix.'%')->max('order_code');
        $next = $last ? (int) substr($last, -4) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
