<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * شكل بيانات المستخدم في ردود الـ API.
 * كلمة المرور لا تظهر أبداً.
 *
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role?->name?->value,
            'is_active' => $this->is_active,
            'default_location' => [
                'latitude' => $this->default_latitude !== null ? (float) $this->default_latitude : null,
                'longitude' => $this->default_longitude !== null ? (float) $this->default_longitude : null,
                'address' => $this->default_delivery_address,
            ],
            // يظهر فقط لمسؤول المشتل
            'nursery' => $this->when(
                $this->isNurseryManager() && $this->relationLoaded('nursery') && $this->nursery,
                fn () => [
                    'id' => $this->nursery->id,
                    'name' => $this->nursery->name,
                ]
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
