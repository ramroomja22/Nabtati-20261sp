<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Garden\StoreUserPlantRequest;
use App\Http\Requests\Garden\UpdateUserPlantRequest;
use App\Http\Resources\CareLogResource;
use App\Http\Resources\UserPlantDetailResource;
use App\Http\Resources\UserPlantResource;
use App\Models\UserPlant;
use App\Services\Garden\GardenService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GardenController extends Controller
{
    public function __construct(private readonly GardenService $garden)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->garden->list($request->user()), UserPlantResource::class);
    }

    public function store(StoreUserPlantRequest $request): JsonResponse
    {
        $plant = $this->garden->create($request->user(), $request->validated());

        return ApiResponse::created(new UserPlantDetailResource($plant), 'Plant added to your garden.');
    }

    public function show(UserPlant $plant): JsonResponse
    {
        Gate::authorize('manage', $plant);

        return ApiResponse::success(new UserPlantDetailResource($this->garden->details($plant)));
    }

    public function update(UpdateUserPlantRequest $request, UserPlant $plant): JsonResponse
    {
        $plant = $this->garden->update($plant, $request->validated());

        return ApiResponse::success(new UserPlantDetailResource($plant), 'Plant updated.');
    }

    public function destroy(UserPlant $plant): JsonResponse
    {
        Gate::authorize('manage', $plant);

        $this->garden->delete($plant);

        return ApiResponse::success(null, 'Plant removed from your garden.');
    }

    public function logs(UserPlant $plant): JsonResponse
    {
        Gate::authorize('manage', $plant);

        return ApiResponse::paginated($this->garden->logs($plant), CareLogResource::class);
    }
}
