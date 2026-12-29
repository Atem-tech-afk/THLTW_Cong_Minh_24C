<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Stock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * GET /api/orders — Danh sách đơn hàng của chính user (lọc theo status, phân trang).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(Order::STATUS_LABELS))],
        ]);

        $orders = $request->user()
            ->orders()
            ->withCount('details')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /**
     * POST /api/orders — Đặt hàng / Thanh toán từ giỏ hàng trong DB::transaction.
     */
    public function store(CheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $cartItems = $user->carts()->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'message' => 'Giỏ hàng đang trống.',
            ], 422);
        }

        $order = DB::transaction(function () use ($request, $user, $cartItems) {
            $variantIds = $cartItems->pluck('product_variant_id')->unique()->values();

            $variants = ProductVariant::with('product')
                ->whereIn('id', $variantIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $stocks = Stock::whereIn('product_variant_id', $variantIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('product_variant_id');

            $subtotal = 0.0;
            $lines = [];

            foreach ($cartItems as $cartItem) {
                $variant = $variants->get($cartItem->product_variant_id);
                $product = $variant?->product;

                if (! $variant || ! $variant->is_active || ! $product || (int) $product->is_active !== 1) {
                    throw ValidationException::withMessages([
                        'cart' => 'Có sản phẩm trong giỏ đã ngừng bán, vui lòng xóa khỏi giỏ hàng.',
                    ]);
                }

                $stock = $stocks->get($variant->id);
                $stockQty = (int) ($stock?->quantity ?? 0);

                if ($cartItem->quantity > $stockQty) {
                    throw ValidationException::withMessages([
                        'cart' => "{$product->name} ({$variant->size}/{$variant->color}) chỉ còn {$stockQty} trong kho.",
                    ]);
                }

                $price = $variant->finalPrice();
                $subtotal += $price * $cartItem->quantity;

                $lines[] = [
                    'variant' => $variant,
                    'product' => $product,
                    'stock' => $stock,
                    'price' => $price,
                    'quantity' => $cartItem->quantity,
                ];
            }

            $promotion = null;
            $discount = 0.0;

            if ($request->filled('promotion_code')) {
                $code = strtoupper(trim((string) $request->input('promotion_code')));
                $promotion = Promotion::where('code', $code)
                    ->lockForUpdate()
                    ->first();

                $reason = $promotion ? $promotion->invalidReason($subtotal) : 'Mã khuyến mãi không tồn tại.';
                if ($reason) {
                    throw ValidationException::withMessages([
                        'promotion_code' => $reason,
                    ]);
                }

                $discount = $promotion->discountFor($subtotal);
                $promotion->increment('used_count');
            }

            $shippingFee = Order::shippingFeeFor($subtotal);

            $order = Order::create([
                ...$request->safe()->except('promotion_code'),
                'order_code' => Order::generateCode(),
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'promotion_id' => $promotion?->id,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total_amount' => $subtotal - $discount + $shippingFee,
                'payment_status' => 'unpaid',
                'status' => Order::PENDING,
            ]);

            foreach ($lines as $line) {
                $order->details()->create([
                    'product_id' => $line['product']->id,
                    'product_variant_id' => $line['variant']->id,
                    'product_name' => $line['product']->name,
                    'size' => $line['variant']->size,
                    'color' => $line['variant']->color,
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                ]);

                $line['stock']->decrement('quantity', $line['quantity']);
            }

            $order->histories()->create([
                'status' => Order::PENDING,
                'note' => 'Khách đặt hàng',
            ]);

            $user->carts()->delete();

            return $order;
        });

        return (new OrderResource($order->load(['details.product', 'histories', 'promotion'])))
            ->additional(['message' => 'Đặt hàng thành công.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /api/orders/{orderCode} — Xem chi tiết đơn hàng của chính user.
     */
    public function show(Request $request, string $orderCode): OrderResource
    {
        $order = $request->user()
            ->orders()
            ->with(['details.product', 'histories.admin', 'promotion'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return new OrderResource($order);
    }

    /**
     * PATCH /api/orders/{orderCode}/cancel — Tự hủy đơn khi đang pending.
     */
    public function cancel(Request $request, string $orderCode): OrderResource|JsonResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $order = $request->user()
            ->orders()
            ->with('details')
            ->where('order_code', $orderCode)
            ->firstOrFail();

        if ($order->status !== Order::PENDING) {
            return response()->json([
                'message' => 'Chỉ hủy được đơn hàng đang ở trạng thái "Chờ xác nhận".',
            ], 422);
        }

        $note = 'Khách hủy đơn'.(! empty($data['reason']) ? ': '.$data['reason'] : '');
        $order->changeStatus(Order::CANCELLED, $note);

        return (new OrderResource($order->load(['details.product', 'histories.admin', 'promotion'])))
            ->additional(['message' => 'Đã hủy đơn hàng.']);
    }
}
