<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserPlantDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nickname' => $this->nickname,
            'notes' => $this->notes,
            'plant_type' => $this->plantType ? new PlantTypeResource($this->plantType) : null,
            'reminders' => CareReminderResource::collection($this->careReminders),
            'recent_logs' => CareLogResource::collection($this->careLogs),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
