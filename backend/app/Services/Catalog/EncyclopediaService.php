<?php

namespace App\Services\Catalog;

use App\Models\PlantType;
use App\Models\SoilType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class EncyclopediaService
{
    public function listPlantTypes(array $filters): LengthAwarePaginator
    {
        return PlantType::query()
            ->when($filters['search'], function ($query, string $search) {
                $query->where(fn ($q) => $q
                    ->where('common_name', 'like', "%{$search}%")
                    ->orWhere('scientific_name', 'like', "%{$search}%"));
            })
            ->when($filters['light_level'], fn ($q, $v) => $q->where('light_level', $v))
            ->when($filters['space_size'], fn ($q, $v) => $q->where('space_size', $v))
            ->when($filters['care_level'], fn ($q, $v) => $q->where('care_level', $v))
            ->orderBy('common_name')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function suggest(array $criteria): Collection
    {
        $criteria = array_filter($criteria);

        return PlantType::query()
            ->get()
            ->each(function (PlantType $plant) use ($criteria) {
                $plant->match_score = collect($criteria)
                    ->filter(fn ($value, $column) => $plant->{$column}?->value === $value)
                    ->count();
            })
            ->filter(fn (PlantType $plant) => $plant->match_score > 0)
            ->sortBy([['match_score', 'desc'], ['common_name', 'asc']])
            ->take(10)
            ->values();
    }

    public function withAvailability(Model $type): Model
    {
        return $type->load(['products' => fn ($q) => $q
            ->visible()
            ->with('nursery')
            ->orderBy('price')]);
    }

    public function updateImage(Model $type, UploadedFile $image, string $folder): Model
    {
        $oldPath = $type->image_path;

        $type->update(['image_path' => $image->store($folder, 'public')]);

        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return $type->fresh();
    }

    public function createPlantType(array $data): PlantType
    {
        return PlantType::create($data);
    }

    public function updatePlantType(PlantType $plantType, array $data): PlantType
    {
        $plantType->update($data);

        return $plantType->fresh();
    }

    public function deletePlantType(PlantType $plantType): void
    {
        if ($plantType->products()->exists()) {
            throw new ConflictHttpException('This plant type is linked to nursery products and cannot be deleted.');
        }

        $plantType->delete();
    }

    public function listSoilTypes(array $filters): LengthAwarePaginator
    {
        return SoilType::query()
            ->when($filters['search'], function ($query, string $search) {
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('scientific_name', 'like', "%{$search}%"));
            })
            ->orderBy('name')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function createSoilType(array $data): SoilType
    {
        return SoilType::create($data);
    }

    public function updateSoilType(SoilType $soilType, array $data): SoilType
    {
        $soilType->update($data);

        return $soilType->fresh();
    }

    public function deleteSoilType(SoilType $soilType): void
    {
        if ($soilType->products()->exists()) {
            throw new ConflictHttpException('This soil type is linked to nursery products and cannot be deleted.');
        }

        $soilType->delete();
    }
}
