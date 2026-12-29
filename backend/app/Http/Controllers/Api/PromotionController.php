<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Promotion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromotionController extends Controller
{
    /**
     * POST /api/promotions/check — Kiểm tra mã khuyến mãi và tính thử tổng tiền giỏ hàng.
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ], [
            'code.required' => 'Vui lòng nhập mã khuyến mãi.',
        ]);

        $items = $request->user()
            ->carts()
            ->with('variant.product')
            ->get();

        $subtotal = (float) $items->sum(fn (Cart $item) => $item->lineSubtotal());

        if ($subtotal <= 0) {
            return response()->json([
                'message' => 'Giỏ hàng đang trống.',
            ], 422);
        }

        $code = strtoupper(trim($data['code']));
        $promotion = Promotion::where('code', $code)->first();
        $reason = $promotion ? $promotion->invalidReason($subtotal) : 'Mã khuyến mãi không tồn tại.';

        if ($reason) {
            return response()->json([
                'message' => $reason,
                'errors' => ['code' => [$reason]],
            ], 422);
        }

        $discount = $promotion->discountFor($subtotal);
        $shippingFee = Order::shippingFeeFor($subtotal);

        return response()->json([
            'message' => 'Áp dụng mã khuyến mãi thành công.',
            'data' => [
                'code' => $promotion->code,
                'name' => $promotion->name,
                'discount_type' => $promotion->discount_type,
                'discount_value' => (float) $promotion->discount_value,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total_amount' => $subtotal - $discount + $shippingFee,
            ],
        ]);
    }
}
