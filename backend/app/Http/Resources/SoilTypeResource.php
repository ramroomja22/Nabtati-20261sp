<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SoilTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'scientific_name' => $this->scientific_name,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'composition' => $this->composition,
            'properties' => $this->properties,
            'ph_range' => $this->ph_range,
            'drainage_info' => $this->drainage_info,
            'use_info' => $this->use_info,
            'available_in' => AvailableProductResource::collection($this->whenLoaded('products')),
        ];
    }
}
