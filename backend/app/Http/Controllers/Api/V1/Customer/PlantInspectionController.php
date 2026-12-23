<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inspections\StorePlantInspectionRequest;
use App\Http\Resources\PlantInspectionResource;
use App\Models\PlantInspection;
use App\Services\PlantHealth\PlantInspectionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlantInspectionController extends Controller
{
    public function __construct(private readonly PlantInspectionService $inspections)
    {
    }

    public function store(StorePlantInspectionRequest $request): JsonResponse
    {
        $inspection = $this->inspections->inspect(
            $request->user(),
            $request->file('image'),
            $request->validated('user_plant_id'),
        );

        return ApiResponse::created(new PlantInspectionResource($inspection), 'Plant image analyzed.');
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->inspections->list($request->user()), PlantInspectionResource::class);
    }

    public function show(PlantInspection $inspection): JsonResponse
    {
        Gate::authorize('manage', $inspection);

        return ApiResponse::success(new PlantInspectionResource($inspection->load('userPlant')));
    }

    public function destroy(PlantInspection $inspection): JsonResponse
    {
        Gate::authorize('manage', $inspection);

        $this->inspections->delete($inspection);

        return ApiResponse::success(null, 'Inspection deleted.');
    }
}
