<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * بيانات المشتل: يستخدمها مسؤول المشتل، وصفحة المشتل للعملاء.
 * بيانات المحفظة ظاهرة لأن العميل يحتاجها ليحوّل ثمن الطلب.
 *
 * @mixin \App\Models\Nursery
 */
class NurseryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'location' => [
                'latitude' => (float) $this->latitude,
                'longitude' => (float) $this->longitude,
            ],
            'phone' => $this->phone,
            'store_status' => $this->store_status?->value,
            'services' => [
                'delivery_available' => $this->delivery_service_available,
                'delivery_base_fee' => (float) $this->delivery_base_fee,
                'delivery_fee_per_km' => (float) $this->delivery_fee_per_km,
                'arrangement_available' => $this->arrangement_service_available,
                'arrangement_fee' => (float) $this->arrangement_fee,
            ],
            'wallet' => [
                'name' => $this->wallet_name,
                'account' => $this->wallet_account,
            ],
            // يظهر فقط عند إرسال موقع المستخدم في تصفح المشاتل
            'distance_km' => $this->when(
                isset($this->resource->distance_km),
                fn () => round((float) $this->resource->distance_km, 2)
            ),
            'products_count' => $this->whenCounted('products'),
            'categories_count' => $this->whenCounted('categories'),
        ];
    }
}
