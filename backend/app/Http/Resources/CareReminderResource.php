<?php

namespace App\Http\Resources;

use App\Enums\CareStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CareReminderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $daysLeft = (int) today()->diffInDays($this->next_date, false);

        return [
            'id' => $this->id,
            'plant' => $this->whenLoaded('userPlant', fn () => [
                'id' => $this->userPlant->id,
                'nickname' => $this->userPlant->nickname,
            ]),
            'care_type' => $this->care_type->value,
            'care_type_label' => $this->care_type->label(),
            'interval_days' => $this->interval_days,
            'next_date' => $this->next_date->toDateString(),
            'days_left' => $daysLeft,
            'is_due' => $this->status === CareStatus::Active && $daysLeft <= 0,
            'status' => $this->status->value,
        ];
    }
}
