<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlantTypeRequest;
use App\Http\Requests\Admin\UpdatePlantTypeRequest;
use App\Http\Requests\Admin\UploadEncyclopediaImageRequest;
use App\Http\Resources\PlantTypeResource;
use App\Models\PlantType;
use App\Services\Catalog\EncyclopediaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PlantTypeController extends Controller
{
    public function __construct(private readonly EncyclopediaService $service)
    {
    }

    public function store(StorePlantTypeRequest $request): JsonResponse
    {
        $plantType = $this->service->createPlantType($request->validated());

        return ApiResponse::created(new PlantTypeResource($plantType), 'Plant type created successfully.');
    }

    public function update(UpdatePlantTypeRequest $request, PlantType $plantType): JsonResponse
    {
        $plantType = $this->service->updatePlantType($plantType, $request->validated());

        return ApiResponse::success(new PlantTypeResource($plantType), 'Plant type updated successfully.');
    }

    public function uploadImage(UploadEncyclopediaImageRequest $request, PlantType $plantType): JsonResponse
    {
        $plantType = $this->service->updateImage($plantType, $request->file('image'), 'plant-types');

        return ApiResponse::success(new PlantTypeResource($plantType), 'Plant type image uploaded successfully.');
    }

    public function destroy(PlantType $plantType): JsonResponse
    {
        $this->service->deletePlantType($plantType);

        return ApiResponse::success(null, 'Plant type deleted successfully.');
    }
}
