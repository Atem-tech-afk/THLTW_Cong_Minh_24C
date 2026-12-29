<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Promotion;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndPromotionApiTest extends TestCase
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

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Quản trị viên',
            'email' => 'admin@example.com',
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
            'name' => 'Áo thun cơ bản '.$sku,
            'slug' => 'ao-thun-'.$sku,
            'sku' => 'PROD-'.$sku,
            'price' => $price,
            'sale_price' => null,
            'is_active' => 1,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => $sku,
            'size' => 'M',
            'color' => 'Đen',
            'price' => $price,
            'is_active' => $isActive,
        ]);

        Stock::create([
            'product_variant_id' => $variant->id,
            'quantity' => $stockQty,
        ]);

        return $variant;
    }

    public function test_cart_requires_customer_authentication(): void
    {
        $this->getJson('/api/cart')->assertStatus(401);

        $admin = $this->createAdmin();
        $adminToken = $admin->createToken('admin-token')->plainTextToken;

        $this->withToken($adminToken)
            ->getJson('/api/cart')
            ->assertStatus(403);
    }

    public function test_customer_can_add_update_delete_one_many_and_clear_cart(): void
    {
        $customer = $this->createCustomer();
        $otherCustomer = $this->createCustomer('other@example.com');

        $token = $customer->createToken('customer-token')->plainTextToken;
        $otherToken = $otherCustomer->createToken('customer-token')->plainTextToken;

        $v1 = $this->createVariantWithStock('SKU-001', 200000, 5);
        $v2 = $this->createVariantWithStock('SKU-002', 150000, 10);
        $v3 = $this->createVariantWithStock('SKU-003', 100000, 10);
        $inactiveVariant = $this->createVariantWithStock('SKU-OFF', 100000, 10, false);

        // Empty cart initially
        $this->withToken($token)
            ->getJson('/api/cart')
            ->assertStatus(200)
            ->assertJsonPath('data.total_quantity', 0)
            ->assertJsonPath('data.total_amount', 0);

        // Inactive variant -> 404
        $this->withToken($token)
            ->postJson('/api/cart/items', [
                'product_variant_id' => $inactiveVariant->id,
                'quantity' => 1,
            ])
            ->assertStatus(404);

        // Add v1 (2) -> 201
        $add1 = $this->withToken($token)
            ->postJson('/api/cart/items', [
                'product_variant_id' => $v1->id,
                'quantity' => 2,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.total_quantity', 2)
            ->assertJsonPath('data.total_amount', 400000);

        $item1Id = $add1->json('data.items.0.id');

        // Accumulate v1 (+1 = 3)
        $this->withToken($token)
            ->postJson('/api/cart/items', [
                'product_variant_id' => $v1->id,
                'quantity' => 1,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.items.0.quantity', 3);

        // Exceed stock (3 + 3 = 6 > 5) -> 422
        $this->withToken($token)
            ->postJson('/api/cart/items', [
                'product_variant_id' => $v1->id,
                'quantity' => 3,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        // Other customer cannot update item1 -> 404
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)
            ->putJson("/api/cart/items/{$item1Id}", ['quantity' => 1])
            ->assertStatus(404);

        // Update item1 quantity to 4 -> 200
        $this->app['auth']->forgetGuards();
        $this->withToken($token)
            ->putJson("/api/cart/items/{$item1Id}", ['quantity' => 4])
            ->assertStatus(200)
            ->assertJsonPath('data.items.0.quantity', 4);

        // Add v2 and v3
        $this->withToken($token)
            ->postJson('/api/cart/items', ['product_variant_id' => $v2->id, 'quantity' => 1])
            ->assertStatus(201);
        $add3 = $this->withToken($token)
            ->postJson('/api/cart/items', ['product_variant_id' => $v3->id, 'quantity' => 2])
            ->assertStatus(201);

        $items = $add3->json('data.items');
        $this->assertCount(3, $items);

        $item2Id = $items[1]['id'];
        $item3Id = $items[2]['id'];

        // Delete 1 item (item1)
        $this->withToken($token)
            ->deleteJson("/api/cart/items/{$item1Id}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data.items');

        // Delete many items (item2, item3)
        $this->withToken($token)
            ->deleteJson('/api/cart/items', ['ids' => [$item2Id, $item3Id]])
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.items');

        // Re-add and clear entire cart
        $this->withToken($token)
            ->postJson('/api/cart/items', ['product_variant_id' => $v2->id, 'quantity' => 2])
            ->assertStatus(201);

        $this->withToken($token)
            ->deleteJson('/api/cart')
            ->assertStatus(200);

        $this->withToken($token)
            ->getJson('/api/cart')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.items');
    }

    public function test_customer_can_check_promotion_on_cart(): void
    {
        $customer = $this->createCustomer();
        $token = $customer->createToken('customer-token')->plainTextToken;

        // Empty cart -> 422
        $this->withToken($token)
            ->postJson('/api/promotions/check', ['code' => 'GIAM10'])
            ->assertStatus(422);

        $v1 = $this->createVariantWithStock('SKU-KM1', 200000, 10);

        $this->withToken($token)
            ->postJson('/api/cart/items', ['product_variant_id' => $v1->id, 'quantity' => 2])
            ->assertStatus(201);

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

        // Valid promo check (subtotal 400000 -> discount 40000, shipping 30000 -> total 390000)
        $this->withToken($token)
            ->postJson('/api/promotions/check', ['code' => 'giam10'])
            ->assertStatus(200)
            ->assertJsonPath('data.code', 'GIAM10')
            ->assertJsonPath('data.subtotal', 400000)
            ->assertJsonPath('data.discount', 40000)
            ->assertJsonPath('data.shipping_fee', 30000)
            ->assertJsonPath('data.total_amount', 390000);

        // Also works via GET /api/cart?promotion_code=GIAM10
        $this->withToken($token)
            ->getJson('/api/cart?promotion_code=GIAM10')
            ->assertStatus(200)
            ->assertJsonPath('data.promotion.discount', 40000)
            ->assertJsonPath('data.promotion.final_total', 390000);

        // Non-existent promo -> 422
        $this->withToken($token)
            ->postJson('/api/promotions/check', ['code' => 'KHONGCO'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    }

    public function test_admin_can_crud_promotions_and_cannot_delete_used_promotion(): void
    {
        $customer = $this->createCustomer();
        $customerToken = $customer->createToken('customer-token')->plainTextToken;

        $admin = $this->createAdmin();
        $adminToken = $admin->createToken('admin-token')->plainTextToken;

        // Customer cannot access admin promotions -> 403
        $this->withToken($customerToken)
            ->getJson('/api/admin/promotions')
            ->assertStatus(403);

        // Admin creates promotion -> 201
        $this->app['auth']->forgetGuards();
        $createRes = $this->withToken($adminToken)
            ->postJson('/api/admin/promotions', [
                'code' => 'sale20',
                'name' => 'Giảm 20k',
                'discount_type' => 'fixed',
                'discount_value' => 20000,
                'min_order_value' => 100000,
                'quantity' => 50,
                'start_date' => now()->subDay()->toDateTimeString(),
                'end_date' => now()->addDays(10)->toDateTimeString(),
                'is_active' => true,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', 'SALE20');

        $promoId = $createRes->json('data.id');

        // List & search
        $this->withToken($adminToken)
            ->getJson('/api/admin/promotions?search=SALE20')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        // Update
        $this->withToken($adminToken)
            ->putJson("/api/admin/promotions/{$promoId}", [
                'code' => 'SALE20',
                'name' => 'Giảm 25k',
                'discount_type' => 'fixed',
                'discount_value' => 25000,
                'min_order_value' => 100000,
                'quantity' => 50,
                'start_date' => now()->subDay()->toDateTimeString(),
                'end_date' => now()->addDays(10)->toDateTimeString(),
                'is_active' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Giảm 25k');

        // Block delete if used_count > 0
        Promotion::whereKey($promoId)->update(['used_count' => 1]);
        $this->withToken($adminToken)
            ->deleteJson("/api/admin/promotions/{$promoId}")
            ->assertStatus(422);

        // Allow delete if unused
        Promotion::whereKey($promoId)->update(['used_count' => 0]);
        $this->withToken($adminToken)
            ->deleteJson("/api/admin/promotions/{$promoId}")
            ->assertStatus(200);
    }
}
