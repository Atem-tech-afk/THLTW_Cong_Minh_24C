<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->id,
            'name'     => $this->name,
            'slug'     => $this->slug,
            'image'    => $this->image,
            'description' => $this->description,
            // chỉ xuất hiện khi controller đã with('children')
            'children' => CategoryResource::collection(
                              $this->whenLoaded('children')),
        ];
    }
}
