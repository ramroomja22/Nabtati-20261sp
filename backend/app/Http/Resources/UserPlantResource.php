<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPlantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'notes' => $this->notes,
            'plant_type' => $this->whenLoaded('plantType', fn () => $this->plantType ? [
                'id' => $this->plantType->id,
                'common_name' => $this->plantType->common_name,
                'care_level' => $this->plantType->care_level?->value,
                'light_level' => $this->plantType->light_level?->value,
            ] : null),
            'active_reminders_count' => $this->whenHas('active_reminders_count'),
            'next_care_date' => $this->whenHas('next_care_date', fn () => $this->next_care_date ? substr($this->next_care_date, 0, 10) : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
