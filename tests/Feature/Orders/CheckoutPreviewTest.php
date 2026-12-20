<?php

namespace Tests\Feature\Orders;

use App\Enums\StoreStatus;
use App\Models\Product;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * معاينة السلة: التقسيم حسب المشتل، الرسوم، والمشاكل قبل الإتمام
 */
class CheckoutPreviewTest extends CheckoutTestCase
{
    public function test_only_customers_can_checkout(): void
    {
        $this->postJson('/api/v1/checkout/preview', $this->cart())->assertUnauthorized();

        Sanctum::actingAs(User::factory()->nurseryManager()->create());
        $this->postJson('/api/v1/checkout/preview', $this->cart())->assertForbidden();
    }

    public function test_cart_is_split_by_nursery_with_correct_totals(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/checkout/preview', $this->cart())
            ->assertOk()
            ->assertJsonPath('data.can_checkout', true)
            ->assertJsonCount(2, 'data.orders')
            ->assertJsonPath('data.grand_total', 68000);

        $orders = collect($response->json('data.orders'))->keyBy('nursery.id');
        $this->assertEquals(50000, $orders[$this->nurseryA->id]['total_price']);
        $this->assertEquals(18000, $orders[$this->nurseryB->id]['total_price']);
        $this->assertEquals(0, $orders[$this->nurseryA->id]['delivery_fee']);
    }

    public function test_delivery_fee_is_calculated_from_distance_per_nursery(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/checkout/preview', $this->cart([
            'receive_type' => 'delivery',
            'options' => [['nursery_id' => $this->nurseryB->id, 'receive_type' => 'pickup']],
            ...self::CUSTOMER_LOCATION,
        ]))->assertOk()->assertJsonPath('data.can_checkout', true);

        $orders = collect($response->json('data.orders'))->keyBy('nursery.id');
        $this->assertEquals(7400, $orders[$this->nurseryA->id]['delivery_fee']); // 5000 + 1000 × 2.33 -> 7400
        $this->assertEqualsWithDelta(2.33, $orders[$this->nurseryA->id]['distance_km'], 0.01);
        $this->assertEquals(57400, $orders[$this->nurseryA->id]['total_price']);
        $this->assertSame('pickup', $orders[$this->nurseryB->id]['receive_type']);
        $this->assertEquals(0, $orders[$this->nurseryB->id]['delivery_fee']);
    }

    public function test_arrangement_fee_is_added_only_where_requested_and_available(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/checkout/preview', $this->cart([
            'options' => [
                ['nursery_id' => $this->nurseryA->id, 'arrangement_requested' => true],
                ['nursery_id' => $this->nurseryB->id, 'arrangement_requested' => true],
            ],
        ]))->assertOk()->assertJsonPath('data.can_checkout', false);

        $orders = collect($response->json('data.orders'))->keyBy('nursery.id');
        $this->assertEquals(15000, $orders[$this->nurseryA->id]['arrangement_fee']);
        $this->assertEquals(65000, $orders[$this->nurseryA->id]['total_price']);
        $this->assertNotEmpty($orders[$this->nurseryB->id]['issues']); // المشتل B لا يقدّم خدمة الترتيب
    }

    public function test_problems_are_reported_before_checkout(): void
    {
        $this->nurseryA->update(['store_status' => StoreStatus::Closed]);
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/checkout/preview', [
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 1],
                ['product_id' => $this->productB->id, 'quantity' => 6], // المتوفر 5 فقط
            ],
            'receive_type' => 'delivery', // المشتل B لا يوصّل
            ...self::CUSTOMER_LOCATION,
        ])->assertOk()->assertJsonPath('data.can_checkout', false);

        $orders = collect($response->json('data.orders'))->keyBy('nursery.id');
        $this->assertCount(1, $orders[$this->nurseryA->id]['issues']); // مغلق
        $this->assertCount(2, $orders[$this->nurseryB->id]['issues']); // الكمية + التوصيل
    }

    public function test_busy_store_gives_a_warning_but_allows_checkout(): void
    {
        $this->nurseryA->update(['store_status' => StoreStatus::Busy]);
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/v1/checkout/preview', $this->cart())
            ->assertOk()
            ->assertJsonPath('data.can_checkout', true);

        $orders = collect($response->json('data.orders'))->keyBy('nursery.id');
        $this->assertNotEmpty($orders[$this->nurseryA->id]['warnings']);
    }

    public function test_hidden_or_unknown_products_are_reported_as_unavailable(): void
    {
        $hidden = Product::factory()->hidden()->for($this->nurseryA)->create();
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/checkout/preview', [
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 1],
                ['product_id' => $hidden->id, 'quantity' => 1],
                ['product_id' => 999999, 'quantity' => 1],
            ],
            'receive_type' => 'pickup',
        ])->assertOk()
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonPath('data.unavailable_product_ids', [$hidden->id, 999999]);
    }

    public function test_checkout_data_is_validated(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/v1/checkout/preview', ['items' => [], 'receive_type' => 'drone'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items', 'receive_type']);

        $this->postJson('/api/v1/checkout/preview', [
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 0],
                ['product_id' => $this->productA->id, 'quantity' => 1],
            ],
            'receive_type' => 'pickup',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity', 'items.0.product_id']);

        // توصيل بدون عنوان وموقع
        $this->postJson('/api/v1/checkout/preview', $this->cart(['receive_type' => 'delivery']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['delivery_address', 'delivery_latitude', 'delivery_longitude']);
    }
}
