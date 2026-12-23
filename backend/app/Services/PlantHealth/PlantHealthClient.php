<?php

namespace App\Services\PlantHealth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PlantHealthClient
{
    public function analyze(string $imagePath): array
    {
        $response = Http::timeout(config('nabtati.plant_health.timeout'))
            ->attach('image', file_get_contents($imagePath), basename($imagePath))
            ->post(config('nabtati.plant_health.url'))
            ->throw();

        $label = $response->json('label');
        $confidence = $response->json('confidence');

        if (! is_string($label) || ! is_numeric($confidence)) {
            throw new RuntimeException('Invalid response from the plant health service.');
        }

        return array_filter([
            'label' => $label,
            'confidence' => round((float) $confidence, 4),
            'label_ar' => $response->json('label_ar'),
            'advice' => $response->json('advice'),
        ], fn ($value) => $value !== null);
    }
}
