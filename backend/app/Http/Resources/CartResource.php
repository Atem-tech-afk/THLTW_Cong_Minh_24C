<?php

namespace App\Http\Resources;

use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CartResource extends JsonResource
{
    public function __construct(
        $resource,
        private readonly ?array $promotionPreview = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $items = $this->resource;
        $totalQuantity = (int) $items->sum('quantity');
        $totalAmount = (float) $items->sum(fn (Cart $item) => $item->lineSubtotal());

        $payload = [
            'items' => $items->map(function (Cart $item) {
                $variant = $item->variant;
                $product = $variant?->product;
                $stockQty = (int) ($variant?->stock?->quantity ?? 0);
                $price = $item->unitPrice();
                $isAvailable = $product !== null
                    && (int) $product->is_active === 1
                    && $variant !== null
                    && (bool) $variant->is_active
                    && $item->quantity <= $stockQty;

                return [
                    'id' => $item->id,
                    'product_variant_id' => $item->product_variant_id,
                    'product_id' => $product?->id,
                    'name' => $product?->name,
                    'slug' => $product?->slug,
                    'sku' => $variant?->sku,
                    'size' => $variant?->size,
                    'color' => $variant?->color,
                    'thumbnail_url' => $product?->thumbnail ? Storage::disk('public')->url($product->thumbnail) : null,
                    'price' => $price,
                    'quantity' => $item->quantity,
                    'stock' => $stockQty,
                    'available' => $isAvailable,
                    'subtotal' => $price * $item->quantity,
                ];
            })->values(),
            'total_quantity' => $totalQuantity,
            'total_amount' => $totalAmount,
        ];

        if ($this->promotionPreview !== null) {
            $payload['promotion'] = $this->promotionPreview;
        }

        return $payload;
    }
}
