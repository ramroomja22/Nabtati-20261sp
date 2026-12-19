<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * بيانات المشتل كما يراها مدير النظام (مع بيانات المسؤول وحالة التفعيل)
 *
 * @mixin \App\Models\Nursery
 */
class AdminNurseryResource extends JsonResource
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
            // المشتل مفعّل = حساب مسؤوله مفعّل
            'is_active' => (bool) $this->manager?->is_active,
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
            'manager' => $this->whenLoaded('manager', fn () => [
                'id' => $this->manager->id,
                'name' => $this->manager->name,
                'email' => $this->manager->email,
                'phone' => $this->manager->phone,
            ]),
            'products_count' => $this->whenCounted('products'),
            'orders_count' => $this->whenCounted('orders'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
