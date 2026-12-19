<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ListPlantTypesRequest;
use App\Http\Resources\PlantTypeResource;
use App\Models\PlantType;
use App\Services\Catalog\EncyclopediaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * عرض موسوعة النباتات للجميع (بدون تسجيل دخول)
 */
class PlantTypeController extends Controller
{
    public function __construct(private readonly EncyclopediaService $service)
    {
    }

    /** GET /api/v1/plant-types */
    public function index(ListPlantTypesRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listPlantTypes($request->filters()), PlantTypeResource::class);
    }

    /** GET /api/v1/plant-types/{plantType} */
    public function show(PlantType $plantType): JsonResponse
    {
        return ApiResponse::success(new PlantTypeResource($plantType));
    }
}
