<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PlantTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'common_name' => $this->common_name,
            'scientific_name' => $this->scientific_name,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'description' => $this->description,
            'care' => [
                'watering' => $this->watering_info,
                'light' => $this->light_info,
                'temperature' => $this->temperature_info,
                'humidity' => $this->humidity_info,
                'fertilizing' => $this->fertilizing_info,
                'suitable_soil' => $this->suitable_soil_info,
            ],
            'light_level' => $this->light_level?->value,
            'space_size' => $this->space_size?->value,
            'care_level' => $this->care_level?->value,
            'match_score' => $this->whenHas('match_score'),
            'available_in' => AvailableProductResource::collection($this->whenLoaded('products')),
        ];
    }
}
