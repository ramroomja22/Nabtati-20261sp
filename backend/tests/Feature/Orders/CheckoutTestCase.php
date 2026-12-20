<?php

namespace Tests\Feature\Orders;

use App\Models\Nursery;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * بيانات مشتركة لاختبارات الطلبات:
 * - مشتل A: توصيل (5000 + 1000/كم) + خدمة ترتيب (15000)
 * - مشتل B: استلام فقط، بدون خدمة ترتيب
 */
abstract class CheckoutTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Nursery $nurseryA;

    protected Nursery $nurseryB;

    protected Product $productA;

    protected Product $productB;

    /** موقع العميل (يبعد 2.33 كم عن مشتل A) */
    protected const CUSTOMER_LOCATION = [
        'delivery_address' => 'Damascus - Mezzeh',
        'delivery_latitude' => 33.5138,
        'delivery_longitude' => 36.2765,
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();

        $this->nurseryA = Nursery::factory()->create([
            'latitude' => 33.5030, 'longitude' => 36.2550,
            'delivery_service_available' => true, 'delivery_base_fee' => 5000, 'delivery_fee_per_km' => 1000,
            'arrangement_service_available' => true, 'arrangement_fee' => 15000,
        ]);

        $this->nurseryB = Nursery::factory()->create([
            'delivery_service_available' => false,
            'arrangement_service_available' => false,
        ]);

        $this->productA = Product::factory()->for($this->nurseryA)->create(['price' => 25000, 'stock_quantity' => 10]);
        $this->productB = Product::factory()->for($this->nurseryB)->create(['price' => 18000, 'stock_quantity' => 5]);
    }

    protected function cart(array $overrides = []): array
    {
        return array_merge([
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 2],
                ['product_id' => $this->productB->id, 'quantity' => 1],
            ],
            'receive_type' => 'pickup',
        ], $overrides);
    }
}
