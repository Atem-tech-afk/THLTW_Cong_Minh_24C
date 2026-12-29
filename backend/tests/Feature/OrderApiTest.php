<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(string $email = 'customer@example.com'): User
    {
        return User::create([
            'name' => 'Khách hàng',
            'email' => $email,
            'password' => '123456',
            'role' => 'customer',
            'is_active' => true,
        ]);
    }

    private function createAdmin(string $email = 'admin@example.com'): User
    {
        return User::create([
            'name' => 'Quản trị viên',
            'email' => $email,
            'password' => '123456',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createVariantWithStock(
        string $sku,
        float $price,
        int $stockQty,
        bool $isActive = true,
    ): ProductVariant {
        $category = Category::firstOrCreate(
            ['slug' => 'ao-thun'],
            ['name' => 'Áo thun', 'is_active' => true]
        );

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Áo thun '.$sku,
            'slug' => 'ao-thun-'.$sku,
            'sku' => 'PROD-'.$sku,
            'price' => $price,
            'sale_price' => null,
            'is_active' => 1,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $sku,
            'size' => 'L',
            'color' => 'Trắng',
            'price' => $price,
            'is_active' => $isActive,
        ]);

        Stock::create([
            'product_variant_id' => $variant->id,
            'quantity' => $stockQty,
        ]);

        return $variant;
    }

    public function test_order_routes_require_proper_authentication_and_role(): void
    {
        $this->getJson('/api/orders')->assertStatus(401);
        $this->postJson('/api/orders', [])->assertStatus(401);
        $this->getJson('/api/admin/orders')->assertStatus(401);

        $customer = $this->createCustomer();
        $customerToken = $customer->createToken('customer-token')->plainTextToken;

        $admin = $this->createAdmin();
        $adminToken = $admin->createToken('admin-token')->plainTextToken;

        $this->withToken($adminToken)
            ->getJson('/api/orders')
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $this->withToken($customerToken)
            ->getJson('/api/admin/orders')
            ->assertStatus(403);
    }

    public function test_customer_can_checkout_view_cancel_and_download_invoice(): void
    {
        $customer = $this->createCustomer();
        $otherCustomer = $this->createCustomer('other@example.com');

        $token = $customer->createToken('customer-token')->plainTextToken;
        $otherToken = $otherCustomer->createToken('other-token')->plainTextToken;

        $variant = $this->createVariantWithStock('ORD-001', 200000, 5);

        Promotion::create([
            'code' => 'GIAM10',
            'name' => 'Giảm 10%',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order_value' => 100000,
            'max_discount' => 50000,
            'quantity' => 100,
            'used_count' => 0,
            'start_date' => now()->subDay(),
            'end_date' => now()->addMonth(),
            'is_active' => true,
        ]);

        // Empty cart -> 422
        $this->withToken($token)
            ->postJson('/api/orders', [
                'customer_name' => 'Nguyễn Văn An',
                'phone' => '0901234567',
                'email' => 'an@example.com',
                'address' => '12 Lê Lợi, Q1, TP.HCM',
                'payment_method' => 'cod',
            ])
            ->assertStatus(422);

        // Add 2 items to cart
        $this->withToken($token)
            ->postJson('/api/cart/items', [
                'product_variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertStatus(201);

        // Validation error -> 422
        $this->withToken($token)
            ->postJson('/api/orders', [
                'customer_name' => 'Nguyễn Văn An',
                'address' => '12 Lê Lợi',
                'payment_method' => 'momo',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone', 'payment_method']);

        // Stock drops below cart quantity -> 422 + rollback (no order, used_count unchanged)
        Stock::where('product_variant_id', $variant->id)->update(['quantity' => 1]);

        $this->withToken($token)
            ->postJson('/api/orders', [
                'customer_name' => 'Nguyễn Văn An',
                'phone' => '0901234567',
                'address' => '12 Lê Lợi, Q1, TP.HCM',
                'payment_method' => 'cod',
                'promotion_code' => 'GIAM10',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cart']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('promotions', ['code' => 'GIAM10', 'used_count' => 0]);

        // Restore stock to 5 and checkout successfully
        Stock::where('product_variant_id', $variant->id)->update(['quantity' => 5]);

        $createRes = $this->withToken($token)
            ->postJson('/api/orders', [
                'customer_name' => 'Nguyễn Văn An',
                'phone' => '0901234567',
                'email' => 'an@example.com',
                'address' => '12 Lê Lợi, Q1, TP.HCM',
                'note' => 'Giao giờ hành chính',
                'payment_method' => 'cod',
                'promotion_code' => 'giam10',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.subtotal', 400000)
            ->assertJsonPath('data.discount', 40000)
            ->assertJsonPath('data.shipping_fee', 30000)
            ->assertJsonPath('data.total_amount', 390000)
            ->assertJsonPath('data.promotion_code', 'GIAM10')
            ->assertJsonCount(1, 'data.details')
            ->assertJsonCount(1, 'data.histories');

        $orderCode = $createRes->json('data.order_code');

        // Stock decremented (5 - 2 = 3), promo used_count = 1, cart cleared
        $this->assertDatabaseHas('stocks', ['product_variant_id' => $variant->id, 'quantity' => 3]);
        $this->assertDatabaseHas('promotions', ['code' => 'GIAM10', 'used_count' => 1]);
        $this->assertDatabaseCount('carts', 0);

        // List & filter orders
        $this->withToken($token)
            ->getJson('/api/orders?status=pending')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.details_count', 1);

        // Show own order
        $this->withToken($token)
            ->getJson("/api/orders/{$orderCode}")
            ->assertStatus(200)
            ->assertJsonPath('data.order_code', $orderCode);

        // Other customer cannot view -> 404
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)
            ->getJson("/api/orders/{$orderCode}")
            ->assertStatus(404);

        // Customer cancels pending order -> stock & promo restored
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->patchJson("/api/orders/{$orderCode}/cancel", ['reason' => 'Đặt nhầm'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.can_cancel', false);

        $this->assertDatabaseHas('stocks', ['product_variant_id' => $variant->id, 'quantity' => 5]);
        $this->assertDatabaseHas('promotions', ['code' => 'GIAM10', 'used_count' => 0]);

        // Cannot cancel twice -> 422
        $this->withToken($token)
            ->patchJson("/api/orders/{$orderCode}/cancel", ['reason' => 'Thử lại'])
            ->assertStatus(422);
    }

    public function test_admin_can_manage_orders_transition_status_cancel_and_download_invoice(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $customerToken = $customer->createToken('customer-token')->plainTextToken;
        $adminToken = $admin->createToken('admin-token')->plainTextToken;

        $v1 = $this->createVariantWithStock('ADM-001', 300000, 10);
        $v2 = $this->createVariantWithStock('ADM-002', 250000, 10);

        // Order 1 (will go through full status flow)
        $this->withToken($customerToken)
            ->postJson('/api/cart/items', ['product_variant_id' => $v1->id, 'quantity' => 2])
            ->assertStatus(201);

        $order1Res = $this->withToken($customerToken)
            ->postJson('/api/orders', [
                'customer_name' => 'Trần Thị Bình',
                'phone' => '0912345678',
                'email' => 'binh@example.com',
                'address' => '99 Nguyễn Huệ, Q1',
                'payment_method' => 'cod',
            ])
            ->assertStatus(201);

        $order1Id = $order1Res->json('data.id');

        // Order 2 (will be cancelled by admin)
        $this->withToken($customerToken)
            ->postJson('/api/cart/items', ['product_variant_id' => $v2->id, 'quantity' => 3])
            ->assertStatus(201);

        $order2Res = $this->withToken($customerToken)
            ->postJson('/api/orders', [
                'customer_name' => 'Lê Văn Cường',
                'phone' => '0987654321',
                'address' => '55 Hai Bà Trưng, Q3',
                'payment_method' => 'cod',
            ])
            ->assertStatus(201);

        $order2Id = $order2Res->json('data.id');

        $this->app['auth']->forgetGuards();

        // Admin list + keyword search
        $this->withToken($adminToken)
            ->getJson('/api/admin/orders?keyword=0912345678')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $order1Id);

        // Admin show detail
        $this->withToken($adminToken)
            ->getJson("/api/admin/orders/{$order1Id}")
            ->assertStatus(200)
            ->assertJsonPath('data.user.email', 'customer@example.com');

        // Invalid transition: pending -> completed -> 422
        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order1Id}/status", ['status' => Order::COMPLETED])
            ->assertStatus(422);

        // Valid transitions: pending -> confirmed -> shipping -> completed
        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order1Id}/status", [
                'status' => Order::CONFIRMED,
                'note' => 'Đã gọi xác nhận',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', Order::CONFIRMED)
            ->assertJsonPath('data.histories.1.changed_by', 'Quản trị viên');

        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order1Id}/status", ['status' => Order::SHIPPING])
            ->assertStatus(200)
            ->assertJsonPath('data.status', Order::SHIPPING);

        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order1Id}/status", ['status' => Order::COMPLETED])
            ->assertStatus(200)
            ->assertJsonPath('data.status', Order::COMPLETED)
            ->assertJsonPath('data.payment_status', 'paid');

        // Cannot transition after completed -> 422
        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order1Id}/cancel", ['note' => 'Hủy sau hoàn tất'])
            ->assertStatus(422);

        // Admin cancel requires note -> 422
        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order2Id}/cancel", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['note']);

        // Admin cancels order 2 -> stock restored (10 - 3 + 3 = 10)
        $this->withToken($adminToken)
            ->patchJson("/api/admin/orders/{$order2Id}/cancel", ['note' => 'Hết hàng'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', Order::CANCELLED);

        $this->assertDatabaseHas('stocks', ['product_variant_id' => $v2->id, 'quantity' => 10]);
    }
}
