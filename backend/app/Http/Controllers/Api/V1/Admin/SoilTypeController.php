<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSoilTypeRequest;
use App\Http\Requests\Admin\UpdateSoilTypeRequest;
use App\Http\Resources\SoilTypeResource;
use App\Models\SoilType;
use App\Services\Catalog\EncyclopediaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Use Case: Manage Product Data (أنواع التربة)
 * القراءة من المسارات العامة: GET /api/v1/soil-types
 */
class SoilTypeController extends Controller
{
    public function __construct(private readonly EncyclopediaService $service)
    {
    }

    /** POST /api/v1/admin/soil-types */
    public function store(StoreSoilTypeRequest $request): JsonResponse
    {
        $soilType = $this->service->createSoilType($request->validated());

        return ApiResponse::created(new SoilTypeResource($soilType), 'Soil type created successfully.');
    }

    /** PUT /api/v1/admin/soil-types/{soil_type} */
    public function update(UpdateSoilTypeRequest $request, SoilType $soilType): JsonResponse
    {
        $soilType = $this->service->updateSoilType($soilType, $request->validated());

        return ApiResponse::success(new SoilTypeResource($soilType), 'Soil type updated successfully.');
    }

    /** DELETE /api/v1/admin/soil-types/{soil_type} */
    public function destroy(SoilType $soilType): JsonResponse
    {
        $this->service->deleteSoilType($soilType);

        return ApiResponse::success(null, 'Soil type deleted successfully.');
    }
}
