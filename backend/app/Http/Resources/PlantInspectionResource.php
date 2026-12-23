<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class PlantInspectionResource extends JsonResource
{
    public const DISCLAIMER = 'هذا تقييم أولي ضمن الفئات التي يدعمها النموذج، وليس تشخيصاً نهائياً لحالة النبتة.';

    public function toArray(Request $request): array
    {
        $confidence = $this->result['confidence'] ?? null;

        return [
            'id' => $this->id,
            'plant' => $this->whenLoaded('userPlant', fn () => $this->userPlant ? [
                'id' => $this->userPlant->id,
                'nickname' => $this->userPlant->nickname,
            ] : null),
            'image_url' => Storage::disk('public')->url($this->image_path),
            'label' => $this->result['label'] ?? null,
            'label_ar' => $this->result['label_ar'] ?? null,
            'confidence' => $confidence,
            'confidence_percent' => $confidence !== null ? (int) round($confidence * 100) : null,
            'advice' => $this->result['advice'] ?? null,
            'disclaimer' => self::DISCLAIMER,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
