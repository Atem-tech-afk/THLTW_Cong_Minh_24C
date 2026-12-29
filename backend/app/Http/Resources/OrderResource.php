<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'can_cancel' => $this->status === Order::PENDING,
            'payment_method' => $this->payment_method,
            'payment_method_label' => Order::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method,
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán',
            'customer' => [
                'name' => $this->customer_name,
                'phone' => $this->phone,
                'email' => $this->email,
                'address' => $this->address,
            ],
            'note' => $this->note,
            'subtotal' => (float) $this->subtotal,
            'discount' => (float) $this->discount,
            'shipping_fee' => (float) $this->shipping_fee,
            'total_amount' => (float) $this->total_amount,
            'promotion_code' => $this->whenLoaded('promotion', fn () => $this->promotion?->code),
            'details_count' => $this->whenCounted('details'),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($detail) => [
                'id' => $detail->id,
                'product_id' => $detail->product_id,
                'product_variant_id' => $detail->product_variant_id,
                'product_name' => $detail->product_name,
                'product_slug' => $detail->product?->slug,
                'size' => $detail->size,
                'color' => $detail->color,
                'thumbnail_url' => $detail->product?->thumbnail
                    ? Storage::disk('public')->url($detail->product->thumbnail)
                    : null,
                'price' => (float) $detail->price,
                'quantity' => $detail->quantity,
                'subtotal' => (float) ($detail->price * $detail->quantity),
            ])->values()),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($h) => [
                'status' => $h->status,
                'status_label' => Order::STATUS_LABELS[$h->status] ?? $h->status,
                'note' => $h->note,
                'changed_by' => $h->changed_by ? $h->admin?->name : null,
                'created_at' => $h->created_at?->format('Y-m-d H:i:s'),
            ])->values()),
            'user' => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
