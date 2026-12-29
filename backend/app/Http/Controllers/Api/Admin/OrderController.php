<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const DETAIL_RELATIONS = ['details.product', 'histories.admin', 'user', 'promotion'];

    /**
     * GET /api/admin/orders — Danh sách tất cả đơn hàng, hỗ trợ lọc & tìm kiếm.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(Order::STATUS_LABELS))],
            'payment_status' => ['nullable', 'string', Rule::in(['unpaid', 'paid'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'keyword' => ['nullable', 'string', 'max:100'],
        ]);

        $orders = Order::withCount('details')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')->toString()))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('keyword'), fn ($q) => $q->where(function ($q) use ($request) {
                $kw = '%'.$request->keyword.'%';
                $q->where('order_code', 'like', $kw)
                    ->orWhere('customer_name', 'like', $kw)
                    ->orWhere('phone', 'like', $kw)
                    ->orWhere('email', 'like', $kw);
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    /**
     * GET /api/admin/orders/{order} — Chi tiết đơn hàng + lịch sử trạng thái + thông tin khách hàng.
     */
    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(self::DETAIL_RELATIONS));
    }

    /**
     * PATCH /api/admin/orders/{order}/status — Cập nhật trạng thái theo đúng luồng.
     */
    public function updateStatus(Request $request, Order $order): OrderResource|JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in([
                Order::CONFIRMED,
                Order::SHIPPING,
                Order::COMPLETED,
                Order::CANCELLED,
            ])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $status = $data['status'];

        if (! $order->canTransitionTo($status)) {
            return response()->json([
                'message' => 'Không thể chuyển đơn từ "'.$order->statusLabel().'" sang "'.Order::STATUS_LABELS[$status].'".',
            ], 422);
        }

        if ($status === Order::CANCELLED && empty($data['note'])) {
            return response()->json([
                'message' => 'Vui lòng ghi lý do hủy đơn.',
            ], 422);
        }

        $order->changeStatus($status, $data['note'] ?? null, $request->user()->id);

        return (new OrderResource($order->load(self::DETAIL_RELATIONS)))
            ->additional(['message' => 'Đã cập nhật trạng thái đơn hàng.']);
    }

    /**
     * PATCH /api/admin/orders/{order}/cancel — Admin hủy đơn (bắt buộc note, hoàn tồn kho & mã KM).
     */
    public function cancel(Request $request, Order $order): OrderResource|JsonResponse
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:255'],
        ], [
            'note.required' => 'Vui lòng ghi lý do hủy đơn.',
        ]);

        if (! $order->canTransitionTo(Order::CANCELLED)) {
            return response()->json([
                'message' => 'Đơn hàng đã hoàn tất hoặc đã hủy, không thể hủy.',
            ], 422);
        }

        $order->changeStatus(Order::CANCELLED, 'Quản trị hủy: '.$data['note'], $request->user()->id);

        return (new OrderResource($order->load(self::DETAIL_RELATIONS)))
            ->additional(['message' => 'Đã hủy đơn hàng, tồn kho đã được hoàn lại.']);
    }
}
