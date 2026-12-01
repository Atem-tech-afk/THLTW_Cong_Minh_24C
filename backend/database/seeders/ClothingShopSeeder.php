<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClothingShopSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Users
        $adminId = DB::table('users')->insertGetId([
            'name'       => 'Admin',
            'email'      => 'admin@example.com',
            'password'   => Hash::make('12345678'),
            'phone'      => '0900000000',
            'role'       => 'admin',
            'is_active'  => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $customerId = DB::table('users')->insertGetId([
            'name'       => 'Trần Thị B',
            'email'      => 'customer@example.com',
            'password'   => Hash::make('12345678'),
            'phone'      => '0987654321',
            'address'    => '123 Nguyễn Huệ, Quận 1, TP.HCM',
            'role'       => 'customer',
            'is_active'  => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Categories (2 cấp: cha -> con)
        $parents = [
            ['name' => 'Thời trang nam', 'slug' => 'thoi-trang-nam'],
            ['name' => 'Thời trang nữ',  'slug' => 'thoi-trang-nu'],
            ['name' => 'Phụ kiện',       'slug' => 'phu-kien'],
        ];
        foreach ($parents as $p) {
            DB::table('categories')->insert($p + [
                'parent_id'   => null,
                'description' => 'Danh mục ' . $p['name'],
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
        $parentIds = DB::table('categories')->whereNull('parent_id')->pluck('id', 'slug');

        $children = [
            ['parent' => 'thoi-trang-nam', 'name' => 'Áo thun nam',   'slug' => 'ao-thun-nam'],
            ['parent' => 'thoi-trang-nam', 'name' => 'Áo sơ mi nam',  'slug' => 'ao-so-mi-nam'],
            ['parent' => 'thoi-trang-nam', 'name' => 'Quần jean nam', 'slug' => 'quan-jean-nam'],
            ['parent' => 'thoi-trang-nu',  'name' => 'Váy đầm',       'slug' => 'vay-dam'],
            ['parent' => 'thoi-trang-nu',  'name' => 'Áo kiểu nữ',    'slug' => 'ao-kieu-nu'],
            ['parent' => 'phu-kien',       'name' => 'Mũ nón',        'slug' => 'mu-non'],
            ['parent' => 'phu-kien',       'name' => 'Túi xách',      'slug' => 'tui-xach'],
        ];
        foreach ($children as $c) {
            DB::table('categories')->insert([
                'parent_id'   => $parentIds[$c['parent']],
                'name'        => $c['name'],
                'slug'        => $c['slug'],
                'description' => 'Danh mục ' . $c['name'],
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
        $cat = DB::table('categories')->pluck('id', 'slug');

        // Products
        $products = [
            ['category_id' => $cat['ao-thun-nam'],   'name' => 'Áo thun basic cotton',   'slug' => 'ao-thun-basic-cotton',   'sku' => 'AT001', 'price' => 199000, 'sale_price' => 159000, 'is_featured' => true],
            ['category_id' => $cat['ao-so-mi-nam'],  'name' => 'Áo sơ mi trắng công sở', 'slug' => 'ao-so-mi-trang-cong-so', 'sku' => 'SM001', 'price' => 349000, 'sale_price' => null,   'is_featured' => true],
            ['category_id' => $cat['quan-jean-nam'], 'name' => 'Quần jean slim fit',     'slug' => 'quan-jean-slim-fit',     'sku' => 'QJ001', 'price' => 450000, 'sale_price' => 399000, 'is_featured' => false],
            ['category_id' => $cat['vay-dam'],       'name' => 'Đầm xòe hoa nhí',        'slug' => 'dam-xoe-hoa-nhi',        'sku' => 'VD001', 'price' => 420000, 'sale_price' => 369000, 'is_featured' => true],
            ['category_id' => $cat['ao-kieu-nu'],    'name' => 'Áo kiểu nữ tay phồng',   'slug' => 'ao-kieu-nu-tay-phong',   'sku' => 'AK001', 'price' => 289000, 'sale_price' => null,   'is_featured' => false],
            ['category_id' => $cat['mu-non'],        'name' => 'Mũ lưỡi trai basic',     'slug' => 'mu-luoi-trai-basic',     'sku' => 'MU001', 'price' => 120000, 'sale_price' => 99000,  'is_featured' => false],
        ];
        foreach ($products as $p) {
            $id = DB::table('products')->insertGetId($p + [
                'thumbnail'         => 'products/' . $p['slug'] . '.jpg',
                'short_description' => 'Chất liệu thoáng mát, form chuẩn.',
                'description'       => 'Mô tả chi tiết cho sản phẩm ' . $p['name'] . '.',
                'is_active'         => true,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            // Product images
            for ($i = 1; $i <= 2; $i++) {
                DB::table('product_images')->insert([
                    'product_id' => $id,
                    'image_path' => "products/{$p['slug']}-{$i}.jpg",
                    'is_primary' => $i === 1,
                    'sort_order' => $i,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Variants + stocks
            foreach (['S', 'M', 'L', 'XL'] as $size) {
                foreach (['Đen', 'Trắng'] as $color) {
                    $variantId = DB::table('product_variants')->insertGetId([
                        'product_id' => $id,
                        'sku'        => $p['sku'] . '-' . $size . '-' . ($color === 'Đen' ? 'BK' : 'WH'),
                        'size'       => $size,
                        'color'      => $color,
                        'is_active'  => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('stocks')->insert([
                        'product_variant_id' => $variantId,
                        'quantity'           => rand(10, 50),
                        'created_at'         => $now,
                        'updated_at'         => $now,
                    ]);
                }
            }
        }

        // Posts
        DB::table('posts')->insert([
            [
                'user_id'      => $adminId,
                'title'        => 'Xu hướng thời trang 2026',
                'slug'         => 'xu-huong-thoi-trang-2026',
                'summary'      => 'Những phong cách nổi bật trong năm nay.',
                'content'      => 'Nội dung bài viết về xu hướng thời trang...',
                'is_published' => true,
                'published_at' => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'user_id'      => $adminId,
                'title'        => 'Cách phối đồ với quần jean',
                'slug'         => 'cach-phoi-do-voi-quan-jean',
                'summary'      => 'Gợi ý phối đồ đơn giản mà đẹp.',
                'content'      => 'Nội dung bài viết về cách phối đồ...',
                'is_published' => true,
                'published_at' => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
        ]);

        // Pages
        DB::table('pages')->insert([
            ['title' => 'Giới thiệu',            'slug' => 'gioi-thieu',            'content' => 'Nội dung trang giới thiệu cửa hàng.', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Chính sách đổi trả',    'slug' => 'chinh-sach-doi-tra',    'content' => 'Đổi trả trong vòng 7 ngày.',          'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['title' => 'Chính sách vận chuyển', 'slug' => 'chinh-sach-van-chuyen', 'content' => 'Giao hàng toàn quốc 2-5 ngày.',      'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // Contacts
        DB::table('contacts')->insert([
            'name'       => 'Nguyễn Văn A',
            'email'      => 'vana@example.com',
            'phone'      => '0901234567',
            'subject'    => 'Hỏi về size áo',
            'message'    => 'Shop tư vấn giúp mình size áo cho người cao 1m70, nặng 65kg.',
            'is_read'    => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Order mẫu
        $variant = DB::table('product_variants')->first();
        $product = DB::table('products')->where('id', $variant->product_id)->first();
        $price   = $product->sale_price ?? $product->price;

        $orderId = DB::table('orders')->insertGetId([
            'user_id'        => $customerId,
            'order_code'     => 'DH' . $now->format('Ymd') . '001',
            'customer_name'  => 'Trần Thị B',
            'phone'          => '0987654321',
            'email'          => 'customer@example.com',
            'address'        => '123 Nguyễn Huệ, Quận 1, TP.HCM',
            'shipping_fee'   => 30000,
            'total_amount'   => ($price * 2) + 30000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status'         => 'pending',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        DB::table('order_details')->insert([
            'order_id'           => $orderId,
            'product_id'         => $product->id,
            'product_variant_id' => $variant->id,
            'product_name'       => $product->name,
            'size'               => $variant->size,
            'color'              => $variant->color,
            'price'              => $price,
            'quantity'           => 2,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);
    }
}