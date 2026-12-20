<?php

namespace App\Services\Catalog;

use App\Models\PlantType;
use App\Models\SoilType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Use Case: Manage Product Data (موسوعة النباتات والتربة)
 * القراءة متاحة للجميع، والإضافة والتعديل والحذف لمدير النظام فقط.
 */
class EncyclopediaService
{
    // ---------------- Plant Types ----------------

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

    public function createPlantType(array $data): PlantType
    {
        return PlantType::create($data);
    }

    public function updatePlantType(PlantType $plantType, array $data): PlantType
    {
        $plantType->update($data);

        return $plantType->fresh();
    }

    /**
     * لا يُحذف نوع نبات مرتبط بمنتجات في المشاتل (للحفاظ على صحة البيانات)
     */
    public function deletePlantType(PlantType $plantType): void
    {
        if ($plantType->products()->exists()) {
            throw new ConflictHttpException('This plant type is linked to nursery products and cannot be deleted.');
        }

        $plantType->delete();
    }

    // ---------------- Soil Types ----------------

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
