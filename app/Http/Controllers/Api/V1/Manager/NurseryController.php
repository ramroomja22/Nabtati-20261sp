<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\UpdateNurseryInfoRequest;
use App\Http\Requests\Manager\UpdateNurserySettingsRequest;
use App\Http\Resources\NurseryResource;
use App\Services\Manager\NurserySettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Use Case: Manage Nursery Service Settings
 */
class NurseryController extends ManagerController
{
    public function __construct(private readonly NurserySettingsService $service)
    {
    }

    /** GET /api/v1/manager/nursery */
    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new NurseryResource($this->service->details($this->nursery($request))));
    }

    /** PUT /api/v1/manager/nursery */
    public function update(UpdateNurseryInfoRequest $request): JsonResponse
    {
        $nursery = $this->service->updateInfo($this->nursery($request), $request->validated());

        return ApiResponse::success(new NurseryResource($nursery), 'Nursery information updated successfully.');
    }

    /** PUT /api/v1/manager/nursery/settings */
    public function updateSettings(UpdateNurserySettingsRequest $request): JsonResponse
    {
        $nursery = $this->service->updateSettings($this->nursery($request), $request->validated());

        return ApiResponse::success(new NurseryResource($nursery), 'Nursery settings updated successfully.');
    }
}
