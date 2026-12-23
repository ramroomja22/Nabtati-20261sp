<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ListSoilTypesRequest;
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

    public function index(ListSoilTypesRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->listSoilTypes($request->filters()), SoilTypeResource::class);
    }

    public function show(SoilType $soilType): JsonResponse
    {
        return ApiResponse::success(new SoilTypeResource($this->service->withAvailability($soilType)));
    }
}
