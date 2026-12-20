<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * صفحة تفاصيل المنتج للعميل:
 * نفس بيانات ProductResource + معلومات العناية الكاملة من الموسوعة + بيانات المشتل وخدماته.
 *
 * @mixin \App\Models\Product
 */
class ProductDetailResource extends ProductResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'nursery' => [
                'id' => $this->nursery->id,
                'name' => $this->nursery->name,
                'address' => $this->nursery->address,
                'location' => [
                    'latitude' => (float) $this->nursery->latitude,
                    'longitude' => (float) $this->nursery->longitude,
                ],
                'phone' => $this->nursery->phone,
                'store_status' => $this->nursery->store_status?->value,
                'delivery_available' => $this->nursery->delivery_service_available,
                'arrangement_available' => $this->nursery->arrangement_service_available,
            ],
            'plant_type' => $this->plantType ? new PlantTypeResource($this->plantType) : null,
            'soil_type' => $this->soilType ? new SoilTypeResource($this->soilType) : null,
            'seed_details' => $this->seedDetail ? [
                'sowing_instructions' => $this->seedDetail->sowing_instructions,
                'planting_season' => $this->seedDetail->planting_season,
                'germination_days' => $this->seedDetail->germination_days,
                'germination_care' => $this->seedDetail->germination_care,
                'germination_soil' => $this->seedDetail->germinationSoil ? [
                    'id' => $this->seedDetail->germinationSoil->id,
                    'name' => $this->seedDetail->germinationSoil->name,
                ] : null,
            ] : null,
        ]);
    }
}
