<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ListSoilTypesRequest;
use App\Http\Resources\SoilTypeResource;
use App\Models\SoilType;
use App\Services\Catalog\EncyclopediaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * عرض أنواع التربة للجميع (بدون تسجيل دخول)
 */
class SoilTypeController extends Controller
{
    public function __construct(private readonly EncyclopediaService $service)
    {
    }

    /** GET /api/v1/soil-types */
    public function index(ListSoilTypesRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listSoilTypes($request->filters()), SoilTypeResource::class);
    }

    /** GET /api/v1/soil-types/{soilType} */
    public function show(SoilType $soilType): JsonResponse
    {
        return ApiResponse::success(new SoilTypeResource($soilType));
    }
}
