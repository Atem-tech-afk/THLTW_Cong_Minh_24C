<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ClothingShopSeeder extends Seeder
{
    // Chạy seeder tạo dữ liệu mẫu cho toàn bộ cửa hàng thời trang
    public function run(): void
    {
        $now = now();

        // Tạo tài khoản mẫu (Admin và Khách hàng)
        DB::table('users')->updateOrInsert(
            ['email' => 'admin@example.com'],
            [
                'name'       => 'Admin',
                'password'   => Hash::make('12345678'),
                'phone'      => '0900000000',
                'role'       => 'admin',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        $adminId = DB::table('users')->where('email', 'admin@example.com')->value('id');

        DB::table('users')->updateOrInsert(
            ['email' => 'customer@example.com'],
            [
                'name'       => 'Trần Thị B',
                'password'   => Hash::make('12345678'),
                'phone'      => '0987654321',
                'address'    => '123 Nguyễn Huệ, Quận 1, TP.HCM',
                'role'       => 'customer',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        $customerId = DB::table('users')->where('email', 'customer@example.com')->value('id');

        // Tạo danh mục sản phẩm (2 cấp: danh mục cha -> danh mục con)
        $parents = [
            ['name' => 'Thời trang nam', 'slug' => 'thoi-trang-nam', 'sort_order' => 1],
            ['name' => 'Thời trang nữ',  'slug' => 'thoi-trang-nu',  'sort_order' => 2],
            ['name' => 'Phụ kiện',       'slug' => 'phu-kien',       'sort_order' => 3],
        ];
        foreach ($parents as $p) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $p['slug']],
                [
                    'name'        => $p['name'],
                    'parent_id'   => null,
                    'description' => 'Danh mục ' . $p['name'],
                    'sort_order'  => $p['sort_order'],
                    'is_active'   => true,
                    'deleted_at'  => null,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]
            );
        }
        $parentIds = DB::table('categories')->whereNull('parent_id')->pluck('id', 'slug');

        $children = [
            ['parent' => 'thoi-trang-nam', 'name' => 'Áo thun nam',   'slug' => 'ao-thun-nam',   'sort_order' => 1],
            ['parent' => 'thoi-trang-nam', 'name' => 'Áo sơ mi nam',  'slug' => 'ao-so-mi-nam',  'sort_order' => 2],
            ['parent' => 'thoi-trang-nam', 'name' => 'Quần jean nam', 'slug' => 'quan-jean-nam', 'sort_order' => 3],
            ['parent' => 'thoi-trang-nu',  'name' => 'Váy đầm',       'slug' => 'vay-dam',       'sort_order' => 1],
            ['parent' => 'thoi-trang-nu',  'name' => 'Áo kiểu nữ',    'slug' => 'ao-kieu-nu',    'sort_order' => 2],
            ['parent' => 'phu-kien',       'name' => 'Mũ nón',        'slug' => 'mu-non',        'sort_order' => 1],
            ['parent' => 'phu-kien',       'name' => 'Túi xách',      'slug' => 'tui-xach',      'sort_order' => 2],
        ];
        foreach ($children as $c) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $c['slug']],
                [
                    'parent_id'   => $parentIds[$c['parent']],
                    'name'        => $c['name'],
                    'description' => 'Danh mục ' . $c['name'],
                    'sort_order'  => $c['sort_order'],
                    'is_active'   => true,
                    'deleted_at'  => null,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]
            );
        }
        $cat = DB::table('categories')->pluck('id', 'slug');

        // Tạo danh sách thương hiệu mẫu
        $brands = [
            ['name' => 'Nike',     'slug' => 'nike',     'logo' => 'brands/nike.png',     'description' => 'Thương hiệu thời trang và dụng cụ thể thao hàng đầu thế giới.', 'sort_order' => 1],
            ['name' => 'Adidas',   'slug' => 'adidas',   'logo' => 'brands/adidas.png',   'description' => 'Thương hiệu thời trang thể thao nổi tiếng đến từ Đức.',            'sort_order' => 2],
            ['name' => 'Uniqlo',   'slug' => 'uniqlo',   'logo' => 'brands/uniqlo.png',   'description' => 'Thương hiệu thời trang tối giản, chất lượng cao đến từ Nhật Bản.', 'sort_order' => 3],
            ['name' => 'Zara',     'slug' => 'zara',     'logo' => 'brands/zara.png',     'description' => 'Thương hiệu thời trang nhanh phong cách hiện đại từ Tây Ban Nha.', 'sort_order' => 4],
            ['name' => 'H&M',      'slug' => 'hm',       'logo' => 'brands/hm.png',       'description' => 'Thương hiệu thời trang đa dạng phong cách đến từ Thụy Điển.',      'sort_order' => 5],
            ['name' => "Levi's",   'slug' => 'levis',    'logo' => 'brands/levis.png',    'description' => 'Thương hiệu đồ denim và quần jean kinh điển của Mỹ.',              'sort_order' => 6],
            ['name' => 'Coolmate', 'slug' => 'coolmate', 'logo' => 'brands/coolmate.png', 'description' => 'Thương hiệu thời trang nam cơ bản, tiện lợi tại Việt Nam.',       'sort_order' => 7],
            ['name' => 'Routine',  'slug' => 'routine',  'logo' => 'brands/routine.png',  'description' => 'Thương hiệu thời trang thiết kế trẻ trung, thanh lịch tại Việt Nam.', 'sort_order' => 8],
        ];
        foreach ($brands as $b) {
            DB::table('brands')->updateOrInsert(
                ['slug' => $b['slug']],
                [
                    'name'        => $b['name'],
                    'logo'        => $b['logo'],
                    'description' => $b['description'],
                    'sort_order'  => $b['sort_order'],
                    'is_active'   => true,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]
            );
        }

        // Tạo sản phẩm mẫu kèm ảnh và biến thể tồn kho
        $products = [
            ['category_id' => $cat['ao-thun-nam'],   'name' => 'Áo thun basic cotton',   'slug' => 'ao-thun-basic-cotton',   'sku' => 'AT001', 'price' => 199000, 'sale_price' => 159000, 'is_featured' => true],
            ['category_id' => $cat['ao-so-mi-nam'],  'name' => 'Áo sơ mi trắng công sở', 'slug' => 'ao-so-mi-trang-cong-so', 'sku' => 'SM001', 'price' => 349000, 'sale_price' => null,   'is_featured' => true],
            ['category_id' => $cat['quan-jean-nam'], 'name' => 'Quần jean slim fit',     'slug' => 'quan-jean-slim-fit',     'sku' => 'QJ001', 'price' => 450000, 'sale_price' => 399000, 'is_featured' => false],
            ['category_id' => $cat['vay-dam'],       'name' => 'Đầm xòe hoa nhí',        'slug' => 'dam-xoe-hoa-nhi',        'sku' => 'VD001', 'price' => 420000, 'sale_price' => 369000, 'is_featured' => true],
            ['category_id' => $cat['ao-kieu-nu'],    'name' => 'Áo kiểu nữ tay phồng',   'slug' => 'ao-kieu-nu-tay-phong',   'sku' => 'AK001', 'price' => 289000, 'sale_price' => null,   'is_featured' => false],
            ['category_id' => $cat['mu-non'],        'name' => 'Mũ lưỡi trai basic',     'slug' => 'mu-luoi-trai-basic',     'sku' => 'MU001', 'price' => 120000, 'sale_price' => 99000,  'is_featured' => false],
        ];
        foreach ($products as $p) {
            DB::table('products')->updateOrInsert(
                ['slug' => $p['slug']],
                [
                    'category_id'       => $p['category_id'],
                    'name'              => $p['name'],
                    'sku'               => $p['sku'],
                    'price'             => $p['price'],
                    'sale_price'        => $p['sale_price'],
                    'is_featured'       => $p['is_featured'],
                    'thumbnail'         => 'products/' . $p['slug'] . '.jpg',
                    'short_description' => 'Chất liệu thoáng mát, form chuẩn.',
                    'description'       => 'Mô tả chi tiết cho sản phẩm ' . $p['name'] . '.',
                    'is_active'         => true,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]
            );
            $id = DB::table('products')->where('slug', $p['slug'])->value('id');

            // Tạo ảnh phụ cho sản phẩm (ảnh đầu tiên là ảnh chính)
            for ($i = 1; $i <= 2; $i++) {
                $imagePath = "products/{$p['slug']}-{$i}.jpg";
                DB::table('product_images')->updateOrInsert(
                    ['product_id' => $id, 'image_path' => $imagePath],
                    [
                        'is_primary' => $i === 1,
                        'sort_order' => $i,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            // Tạo biến thể theo size/màu sắc và số lượng tồn kho ban đầu
            foreach (['S', 'M', 'L', 'XL'] as $size) {
                foreach (['Đen', 'Trắng'] as $color) {
                    $variantSku = $p['sku'] . '-' . $size . '-' . ($color === 'Đen' ? 'BK' : 'WH');
                    DB::table('product_variants')->updateOrInsert(
                        ['sku' => $variantSku],
                        [
                            'product_id' => $id,
                            'size'       => $size,
                            'color'      => $color,
                            'is_active'  => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]
                    );
                    $variantId = DB::table('product_variants')->where('sku', $variantSku)->value('id');

                    if (! DB::table('stocks')->where('product_variant_id', $variantId)->exists()) {
                        DB::table('stocks')->insert([
                            'product_variant_id' => $variantId,
                            'quantity'           => rand(10, 50),
                            'created_at'         => $now,
                            'updated_at'         => $now,
                        ]);
                    }
                }
            }
        }

        // Tạo bài viết tin tức mẫu
        $posts = [
            [
                'user_id'      => $adminId,
                'title'        => 'Xu hướng thời trang 2026',
                'slug'         => 'xu-huong-thoi-trang-2026',
                'summary'      => 'Những phong cách nổi bật trong năm nay.',
                'content'      => 'Nội dung bài viết về xu hướng thời trang...',
                'is_published' => true,
                'published_at' => $now,
            ],
            [
                'user_id'      => $adminId,
                'title'        => 'Cách phối đồ với quần jean',
                'slug'         => 'cach-phoi-do-voi-quan-jean',
                'summary'      => 'Gợi ý phối đồ đơn giản mà đẹp.',
                'content'      => 'Nội dung bài viết về cách phối đồ...',
                'is_published' => true,
                'published_at' => $now,
            ],
        ];
        foreach ($posts as $post) {
            DB::table('posts')->updateOrInsert(
                ['slug' => $post['slug']],
                $post + ['created_at' => $now, 'updated_at' => $now]
            );
        }

        // Tạo các trang tĩnh mẫu (Giới thiệu, Chính sách...)
        $pages = [
            ['title' => 'Giới thiệu',            'slug' => 'gioi-thieu',            'content' => 'Nội dung trang giới thiệu cửa hàng.'],
            ['title' => 'Chính sách đổi trả',    'slug' => 'chinh-sach-doi-tra',    'content' => 'Đổi trả trong vòng 7 ngày.'],
            ['title' => 'Chính sách vận chuyển', 'slug' => 'chinh-sach-van-chuyen', 'content' => 'Giao hàng toàn quốc 2-5 ngày.'],
        ];
        foreach ($pages as $page) {
            DB::table('pages')->updateOrInsert(
                ['slug' => $page['slug']],
                $page + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // Tạo liên hệ mẫu từ khách hàng
        if (! DB::table('contacts')->where('email', 'vana@example.com')->where('subject', 'Hỏi về size áo')->exists()) {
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
        }

        // Tạo đơn hàng mẫu kèm chi tiết đơn hàng
        $orderCode = 'DH' . $now->format('Ymd') . '001';
        if (! DB::table('orders')->where('order_code', $orderCode)->exists()) {
            $variant = DB::table('product_variants')->first();
            $product = DB::table('products')->where('id', $variant->product_id)->first();
            $price   = $product->sale_price ?? $product->price;

            $orderId = DB::table('orders')->insertGetId([
                'user_id'        => $customerId,
                'order_code'     => $orderCode,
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

        // Tạo mã khuyến mãi mẫu (promotions)
        $promotions = [
            [
                'code'            => 'GIAM10',
                'name'            => 'Giảm 10% tối đa 50.000đ',
                'discount_type'   => 'percent',
                'discount_value'  => 10,
                'min_order_value' => 100000,
                'max_discount'    => 50000,
                'quantity'        => 100,
                'used_count'      => 0,
                'start_date'      => $now->copy()->subDay(),
                'end_date'        => $now->copy()->addMonths(3),
                'is_active'       => true,
            ],
            [
                'code'            => 'GIAM30K',
                'name'            => 'Giảm thẳng 30.000đ cho đơn từ 200.000đ',
                'discount_type'   => 'fixed',
                'discount_value'  => 30000,
                'min_order_value' => 200000,
                'max_discount'    => null,
                'quantity'        => 50,
                'used_count'      => 0,
                'start_date'      => $now->copy()->subDay(),
                'end_date'        => $now->copy()->addMonths(3),
                'is_active'       => true,
            ],
        ];
        foreach ($promotions as $promo) {
            DB::table('promotions')->updateOrInsert(
                ['code' => $promo['code']],
                $promo + ['created_at' => $now, 'updated_at' => $now]
            );
        }

        // Tạo giỏ hàng mẫu cho khách hàng (customer@example.com) nếu giỏ đang trống
        if ($customerId && ! DB::table('carts')->where('user_id', $customerId)->exists()) {
            $sampleVariants = DB::table('product_variants')->where('is_active', true)->limit(2)->get();
            foreach ($sampleVariants as $index => $sampleVariant) {
                DB::table('carts')->insert([
                    'user_id'            => $customerId,
                    'session_id'         => null,
                    'product_variant_id' => $sampleVariant->id,
                    'quantity'           => $index === 0 ? 2 : 1,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }
        }
    }
}
