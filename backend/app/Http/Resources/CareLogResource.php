<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CareLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'care_type' => $this->care_type->value,
            'care_type_label' => $this->care_type->label(),
            'care_reminder_id' => $this->care_reminder_id,
            'performed_at' => $this->performed_at?->toIso8601String(),
            'notes' => $this->notes,
        ];
    }
}
