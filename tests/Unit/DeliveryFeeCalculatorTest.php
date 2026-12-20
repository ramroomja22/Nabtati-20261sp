<?php

namespace Tests\Unit;

use App\Models\Nursery;
use App\Services\Orders\DeliveryFeeCalculator;
use Tests\TestCase;

/**
 * حساب المسافة (Haversine) ورسوم التوصيل
 */
class DeliveryFeeCalculatorTest extends TestCase
{
    private DeliveryFeeCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new DeliveryFeeCalculator();
    }

    public function test_distance_between_two_points_in_damascus(): void
    {
        // المزة (موقع العميلة التجريبية) -> مشتل الياسمين
        $distance = $this->calculator->distanceKm(33.5138, 36.2765, 33.5030, 36.2550);

        $this->assertEqualsWithDelta(2.33, $distance, 0.01);
    }

    public function test_distance_to_the_same_point_is_zero(): void
    {
        $this->assertSame(0.0, $this->calculator->distanceKm(33.5, 36.3, 33.5, 36.3));
    }

    public function test_fee_is_base_plus_per_km_rounded_up_to_100(): void
    {
        $nursery = new Nursery(['delivery_base_fee' => 5000, 'delivery_fee_per_km' => 1000]);

        $this->assertSame(7400.0, $this->calculator->feeForDistance($nursery, 2.33)); // 7330 -> 7400
        $this->assertSame(5000.0, $this->calculator->feeForDistance($nursery, 0.0));
        $this->assertSame(15000.0, $this->calculator->feeForDistance($nursery, 10.0));
    }

    public function test_calculate_uses_the_nursery_location(): void
    {
        $nursery = new Nursery([
            'latitude' => 33.5030, 'longitude' => 36.2550,
            'delivery_base_fee' => 5000, 'delivery_fee_per_km' => 1000,
        ]);

        $result = $this->calculator->calculate($nursery, 33.5138, 36.2765);

        $this->assertEqualsWithDelta(2.33, $result['distance_km'], 0.01);
        $this->assertSame(7400.0, $result['fee']);
    }
}
