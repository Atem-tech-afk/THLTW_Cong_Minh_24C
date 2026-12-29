<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
   // Hỗ trợ API token (Sanctum), Factory tạo dữ liệu mẫu và gửi thông báo
   use HasApiTokens, HasFactory, Notifiable;

    // Danh sách các cột cho phép gán hàng loạt (mass assignment)
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'avatar',
        'role',
        'is_active',
    ];

    // Các trường bị ẩn khi chuyển model sang mảng hoặc JSON
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Ép kiểu dữ liệu (tự động băm mật khẩu và chuyển đổi kiểu boolean/datetime)
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    // Quan hệ: các dòng sản phẩm trong giỏ hàng của người dùng
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    // Quan hệ: các đơn hàng của người dùng
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}