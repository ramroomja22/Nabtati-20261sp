<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ListPlantTypesRequest;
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

    public function index(ListPlantTypesRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listPlantTypes($request->filters()), PlantTypeResource::class);
    }

    public function show(PlantType $plantType): JsonResponse
    {
        return ApiResponse::success(new PlantTypeResource($this->service->withAvailability($plantType)));
    }
}
