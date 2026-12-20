<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * نوع تربة من الموسوعة
 *
 * @mixin \App\Models\SoilType
 */
class SoilTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'scientific_name' => $this->scientific_name,
            'composition' => $this->composition,
            'properties' => $this->properties,
            'ph_range' => $this->ph_range,
            'drainage_info' => $this->drainage_info,
            'use_info' => $this->use_info,
        ];
    }
}
