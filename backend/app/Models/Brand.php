<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Brand extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active'  => 'integer',
        ];
    }

    protected $fillable = [
        'name',
        'slug',
        'logo',
        'description',
        'sort_order',
        'is_active',
    ];

    // Scope: Brand::active() -> lọc is_active = 1
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', 1);
    }
}
