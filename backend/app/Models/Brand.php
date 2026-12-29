<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    // Kích hoạt xóa mềm (lưu thời gian xóa vào cột deleted_at)
    use SoftDeletes;

    // Ép kiểu dữ liệu khi đọc từ cơ sở dữ liệu
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active'  => 'integer',
        ];
    }

    // Danh sách các cột cho phép gán hàng loạt (mass assignment)
    protected $fillable = [
        'name',
        'slug',
        'logo',
        'description',
        'sort_order',
        'is_active',
    ];

    // Quan hệ: một thương hiệu có nhiều sản phẩm
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    // Scope: Brand::active() -> lọc is_active = 1
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', 1);
    }
}
