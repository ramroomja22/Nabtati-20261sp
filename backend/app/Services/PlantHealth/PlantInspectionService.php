<?php

namespace App\Services\PlantHealth;

use App\Models\PlantInspection;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

class PlantInspectionService
{
    public function __construct(private readonly PlantHealthClient $client)
    {
    }

    public function inspect(User $user, UploadedFile $image, ?int $userPlantId): PlantInspection
    {
        $path = $image->store('inspections', 'public');

        try {
            $result = $this->client->analyze(Storage::disk('public')->path($path));
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            Log::error('Plant health analysis failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            throw new ServiceUnavailableHttpException(null, 'Plant analysis is temporarily unavailable. Please try again later.');
        }

        return $user->plantInspections()->create([
            'user_plant_id' => $userPlantId,
            'image_path' => $path,
            'result' => $result,
        ])->load('userPlant');
    }

    public function list(User $user): LengthAwarePaginator
    {
        return $user->plantInspections()
            ->with('userPlant')
            ->latest('id')
            ->paginate(20);
    }

    public function delete(PlantInspection $inspection): void
    {
        Storage::disk('public')->delete($inspection->image_path);

        $inspection->delete();
    }
}
