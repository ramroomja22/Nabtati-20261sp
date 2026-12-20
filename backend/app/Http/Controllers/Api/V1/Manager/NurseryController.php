<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\UpdateNurseryInfoRequest;
use App\Http\Requests\Manager\UpdateNurserySettingsRequest;
use App\Http\Resources\NurseryResource;
use App\Services\Manager\NurserySettingsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NurseryController extends ManagerController
{
    public function __construct(private readonly NurserySettingsService $service)
    {
    }

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new NurseryResource($this->service->details($this->nursery($request))));
    }

    public function update(UpdateNurseryInfoRequest $request): JsonResponse
    {
        $nursery = $this->service->updateInfo($this->nursery($request), $request->validated());

        return ApiResponse::success(new NurseryResource($nursery), 'Nursery information updated successfully.');
    }

    public function updateSettings(UpdateNurserySettingsRequest $request): JsonResponse
    {
        $nursery = $this->service->updateSettings($this->nursery($request), $request->validated());

        return ApiResponse::success(new NurseryResource($nursery), 'Nursery settings updated successfully.');
    }
}
