<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpecialRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_type' => $this->request_type->value,
            'request_type_label' => $this->request_type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'nursery' => $this->whenLoaded('nursery', fn () => [
                'id' => $this->nursery->id,
                'name' => $this->nursery->name,
                'phone' => $this->nursery->phone,
            ]),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
            ]),
            'required_date' => $this->required_date->toDateString(),
            'total_price' => $this->total_price !== null ? (float) $this->total_price : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
