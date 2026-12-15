<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'price'       => 'float',
            'sale_price'  => 'float',
            'is_featured' => 'boolean',
            'is_active'   => 'integer',
        ];
    }

    protected $fillable = [
        'category_id',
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
}
