<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    // Kích hoạt xóa mềm (lưu thời gian xóa vào cột deleted_at)
    use SoftDeletes;

    // Ép kiểu dữ liệu khi đọc từ cơ sở dữ liệu
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'brand_id'    => 'integer',
            'price'       => 'float',
            'sale_price'  => 'float',
            'is_featured' => 'boolean',
            'is_active'   => 'integer',
        ];
    }

    // Danh sách các cột cho phép gán hàng loạt (mass assignment)
    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'sku',
        'thumbnail',
        'short_description',
        'description',
        'price',
        'sale_price',
        'is_featured',
        'is_active',
    ];

    // Quan hệ: sản phẩm thuộc về một danh mục
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Quan hệ: sản phẩm thuộc về một thương hiệu
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    // Quan hệ: sản phẩm có nhiều biến thể (size/màu)
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    // Scope: Product::active() -> lọc is_active = 1
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', 1);
    }

    // Scope: Product::featured() -> lọc is_featured = true
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    // Giá bán thực tế: ưu tiên giá khuyến mãi (sale_price) nếu có
    public function finalPrice(): float
    {
        return (float) ($this->sale_price ?? $this->price);
    }
}
