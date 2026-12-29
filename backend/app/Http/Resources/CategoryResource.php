<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    // Chuyển đổi dữ liệu Category thành mảng JSON trả về cho API
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'parent_id'   => $this->parent_id,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'image'       => $this->image,
            'description' => $this->description,
            'sort_order'  => $this->sort_order,
            'is_active'   => $this->is_active,
            // Chỉ xuất hiện khi controller đã eager-load quan hệ 'parent'
            'parent'      => new CategoryResource($this->whenLoaded('parent')),
            // Chỉ xuất hiện khi controller đã eager-load quan hệ 'children'
            'children'    => CategoryResource::collection(
                $this->whenLoaded('children')
            ),
            'created_at'  => $this->created_at,
            'updated_at'  => $this->updated_at,
            // Chỉ hiển thị thời gian xóa mềm nếu bản ghi đang nằm trong thùng rác
            'deleted_at'  => $this->whenNotNull($this->deleted_at),
        ];
    }
}
