<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /**
     * GET /api/cart — Xem giỏ hàng (có thể kèm ?promotion_code=... để xem trước giảm giá).
     */
    public function index(Request $request): CartResource|JsonResponse
    {
        $items = $this->loadUserCart($request);
        $promotionPreview = null;

        if ($request->filled('promotion_code')) {
            $subtotal = (float) $items->sum(fn (Cart $item) => $item->lineSubtotal());
            if ($subtotal <= 0) {
                return response()->json(['message' => 'Giỏ hàng đang trống.'], 422);
            }

            $code = strtoupper(trim((string) $request->query('promotion_code')));
            $promotion = Promotion::where('code', $code)->first();
            $reason = $promotion ? $promotion->invalidReason($subtotal) : 'Mã khuyến mãi không tồn tại.';

            if ($reason) {
                return response()->json([
                    'message' => $reason,
                    'errors' => ['promotion_code' => [$reason]],
                ], 422);
            }

            $discount = $promotion->discountFor($subtotal);
            $shippingFee = Order::shippingFeeFor($subtotal);

            $promotionPreview = [
                'code' => $promotion->code,
                'name' => $promotion->name,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'final_total' => $subtotal - $discount + $shippingFee,
            ];
        }

        return new CartResource($items, $promotionPreview);
    }

    /**
     * POST /api/cart/items — Thêm biến thể sản phẩm vào giỏ (cộng dồn nếu đã có).
     */
    public function store(CartItemRequest $request): JsonResponse
    {
        $variant = ProductVariant::with(['product', 'stock'])
            ->active()
            ->whereHas('product', fn ($q) => $q->active())
            ->find($request->integer('product_variant_id'));

        if (! $variant) {
            return response()->json([
                'message' => 'Sản phẩm hoặc phân loại không tồn tại hoặc đã ngừng bán.',
            ], 404);
        }

        $stockQty = (int) ($variant->stock?->quantity ?? 0);
        $userId = $request->user()->id;

        $existing = Cart::where('user_id', $userId)
            ->where('product_variant_id', $variant->id)
            ->first();

        $newQty = ($existing?->quantity ?? 0) + $request->integer('quantity');

        if ($newQty > $stockQty) {
            return $this->outOfStock($variant, $stockQty);
        }

        Cart::updateOrCreate(
            [
                'user_id' => $userId,
                'product_variant_id' => $variant->id,
            ],
            [
                'quantity' => $newQty,
            ]
        );

        return (new CartResource($this->loadUserCart($request)))
            ->additional(['message' => 'Đã thêm vào giỏ hàng.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/cart/items/{id} — Cập nhật số lượng cho 1 dòng trong giỏ.
     */
    public function update(CartItemRequest $request, int $id): CartResource|JsonResponse
    {
        $item = $request->user()
            ->carts()
            ->with(['variant.product', 'variant.stock'])
            ->findOrFail($id);

        $variant = $item->variant;
        if (! $variant || ! $variant->is_active || ! $variant->product || (int) $variant->product->is_active !== 1) {
            return response()->json([
                'message' => 'Sản phẩm hoặc phân loại đã ngừng bán.',
            ], 422);
        }

        $stockQty = (int) ($variant->stock?->quantity ?? 0);
        $newQty = $request->integer('quantity');

        if ($newQty > $stockQty) {
            return $this->outOfStock($variant, $stockQty);
        }

        $item->update(['quantity' => $newQty]);

        return (new CartResource($this->loadUserCart($request)))
            ->additional(['message' => 'Đã cập nhật giỏ hàng.']);
    }

    /**
     * DELETE /api/cart/items/{id} — Xóa 1 dòng khỏi giỏ.
     */
    public function destroy(Request $request, int $id): CartResource
    {
        $request->user()->carts()->findOrFail($id)->delete();

        return (new CartResource($this->loadUserCart($request)))
            ->additional(['message' => 'Đã xóa sản phẩm khỏi giỏ hàng.']);
    }

    /**
     * DELETE /api/cart/items — Xóa nhiều dòng khỏi giỏ theo danh sách ids[].
     */
    public function destroyMany(Request $request): CartResource
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer'],
        ], [
            'ids.required' => 'Vui lòng chọn ít nhất 1 sản phẩm để xóa.',
            'ids.array' => 'Danh sách id không hợp lệ.',
            'ids.min' => 'Vui lòng chọn ít nhất 1 sản phẩm để xóa.',
        ]);

        $request->user()->carts()->whereIn('id', $data['ids'])->delete();

        return (new CartResource($this->loadUserCart($request)))
            ->additional(['message' => 'Đã xóa các sản phẩm đã chọn khỏi giỏ hàng.']);
    }

    /**
     * DELETE /api/cart — Xóa toàn bộ giỏ hàng.
     */
    public function clear(Request $request): JsonResponse
    {
        $request->user()->carts()->delete();

        return response()->json([
            'message' => 'Đã xóa toàn bộ giỏ hàng.',
        ]);
    }

    private function loadUserCart(Request $request)
    {
        return $request->user()
            ->carts()
            ->with(['variant.product', 'variant.stock'])
            ->orderBy('id')
            ->get();
    }

    private function outOfStock(ProductVariant $variant, int $stockQty): JsonResponse
    {
        $name = $variant->product?->name ?? 'Sản phẩm';

        return response()->json([
            'message' => "{$name} ({$variant->size}/{$variant->color}) chỉ còn {$stockQty} trong kho.",
            'errors' => [
                'quantity' => ["Số lượng tối đa có thể mua là {$stockQty}."],
            ],
        ], 422);
    }
}
