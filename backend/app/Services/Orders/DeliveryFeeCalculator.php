<?php

namespace App\Services\Orders;

use App\Models\Nursery;

class DeliveryFeeCalculator
{
    private const EARTH_RADIUS_KM = 6371;

    private const ROUND_TO = 100;

    public function distanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $dLat = deg2rad($toLat - $fromLat);
        $dLng = deg2rad($toLng - $fromLng);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($dLng / 2) ** 2;

        return round(2 * self::EARTH_RADIUS_KM * asin(min(1, sqrt($a))), 2);
    }

    public function feeForDistance(Nursery $nursery, float $distanceKm): float
    {
        $fee = (float) $nursery->delivery_base_fee + ((float) $nursery->delivery_fee_per_km * $distanceKm);

        return (float) (ceil($fee / self::ROUND_TO) * self::ROUND_TO);
    }

    public function calculate(Nursery $nursery, float $customerLat, float $customerLng): array
    {
        $distance = $this->distanceKm((float) $nursery->latitude, (float) $nursery->longitude, $customerLat, $customerLng);

        return [
            'distance_km' => $distance,
            'fee' => $this->feeForDistance($nursery, $distance),
        ];
    }
}
