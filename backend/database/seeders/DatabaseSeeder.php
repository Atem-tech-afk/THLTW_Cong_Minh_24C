<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Khởi tạo dữ liệu mẫu cho cơ sở dữ liệu.
     */
    public function run(): void
    {
        // Tạo tài khoản test mặc định nếu chưa tồn tại
        if (! User::where('email', 'test@example.com')->exists()) {
            User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);
        }

        // Gọi seeder dữ liệu cửa hàng quần áo
        $this->call(ClothingShopSeeder::class);
    }
}
