<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'category_id'       => $this->category_id,
            'category'          => new CategoryResource($this->whenLoaded('category')),
            'name'              => $this->name,
            'slug'              => $this->slug,
            'sku'               => $this->sku,
            'thumbnail'         => $this->thumbnail,
            'short_description' => $this->short_description,
            'description'       => $this->description,
            'price'             => $this->price,
            'sale_price'        => $this->sale_price,
            'is_featured'       => $this->is_featured,
            'is_active'         => $this->is_active,
            'created_at'        => $this->created_at,
            'updated_at'        => $this->updated_at,
            'deleted_at'        => $this->whenNotNull($this->deleted_at),
        ];
    }
}
