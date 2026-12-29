<?php

return [
    // Thông tin cửa hàng (phục vụ hiển thị / in hóa đơn)
    'store' => [
        'name' => env('SHOP_NAME', 'THLTW Shop'),
        'address' => env('SHOP_ADDRESS', 'Địa chỉ cửa hàng'),
        'phone' => env('SHOP_PHONE', '028 0000 0000'),
    ],

    // Phí vận chuyển mặc định và ngưỡng miễn phí vận chuyển
    'shipping_fee' => (int) env('SHOP_SHIPPING_FEE', 30000),
    'free_shipping_from' => (int) env('SHOP_FREE_SHIPPING_FROM', 500000),
];
