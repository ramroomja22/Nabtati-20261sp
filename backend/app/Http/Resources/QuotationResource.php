<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuotationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'price' => (float) $this->price,
            'workers_count' => $this->workers_count,
            'duration' => $this->duration,
            'details' => $this->details,
            'status' => $this->status->value,
            'sent_at' => $this->sent_at?->toIso8601String(),
        ];
    }
}
