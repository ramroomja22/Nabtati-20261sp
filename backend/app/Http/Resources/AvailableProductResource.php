<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AvailableProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'product_id' => $this->id,
            'name' => $this->name,
            'product_type' => $this->product_type->value,
            'price' => (float) $this->price,
            'in_stock' => $this->stock_quantity > 0,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'nursery' => [
                'id' => $this->nursery->id,
                'name' => $this->nursery->name,
                'address' => $this->nursery->address,
            ],
        ];
    }
}
