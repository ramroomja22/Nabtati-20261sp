<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSoilTypeRequest;
use App\Http\Requests\Admin\UpdateSoilTypeRequest;
use App\Http\Requests\Admin\UploadEncyclopediaImageRequest;
use App\Http\Resources\SoilTypeResource;
use App\Models\SoilType;
use App\Services\Catalog\EncyclopediaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SoilTypeController extends Controller
{
    public function __construct(private readonly EncyclopediaService $service)
    {
    }

    public function store(StoreSoilTypeRequest $request): JsonResponse
    {
        $soilType = $this->service->createSoilType($request->validated());

        return ApiResponse::created(new SoilTypeResource($soilType), 'Soil type created successfully.');
    }

    public function update(UpdateSoilTypeRequest $request, SoilType $soilType): JsonResponse
    {
        $soilType = $this->service->updateSoilType($soilType, $request->validated());

        return ApiResponse::success(new SoilTypeResource($soilType), 'Soil type updated successfully.');
    }

    public function uploadImage(UploadEncyclopediaImageRequest $request, SoilType $soilType): JsonResponse
    {
        $soilType = $this->service->updateImage($soilType, $request->file('image'), 'soil-types');

        return ApiResponse::success(new SoilTypeResource($soilType), 'Soil type image uploaded successfully.');
    }

    public function destroy(SoilType $soilType): JsonResponse
    {
        $this->service->deleteSoilType($soilType);

        return ApiResponse::success(null, 'Soil type deleted successfully.');
    }
}
