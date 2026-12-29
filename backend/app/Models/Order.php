<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    /**
     * Đổi trạng thái đơn hàng + ghi lịch sử.
     * Hủy đơn sẽ hoàn tồn kho (stocks) và hoàn lượt dùng mã khuyến mãi.
     * Hoàn tất đơn COD sẽ tự động đánh dấu đã thanh toán.
     */
    public function changeStatus(string $status, ?string $note = null, ?int $adminId = null): void
    {
        DB::transaction(function () use ($status, $note, $adminId) {
            if ($status === self::CANCELLED) {
                $this->loadMissing('details');
                foreach ($this->details as $detail) {
                    if ($detail->product_variant_id) {
                        Stock::where('product_variant_id', $detail->product_variant_id)
                            ->increment('quantity', $detail->quantity);
                    }
                }

                if ($this->promotion_id) {
                    Promotion::whereKey($this->promotion_id)
                        ->where('used_count', '>', 0)
                        ->decrement('used_count');
                }
            }

            $data = ['status' => $status];
            if ($status === self::COMPLETED && $this->payment_method === 'cod') {
                $data['payment_status'] = 'paid';
            }

            $this->update($data);

            $this->histories()->create([
                'status' => $status,
                'note' => $note,
                'changed_by' => $adminId,
            ]);
        });
    }
}
