<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListNurseriesRequest;
use App\Http\Requests\Admin\UpdateStatusRequest;
use App\Http\Resources\Admin\AdminNurseryResource;
use App\Models\Nursery;
use App\Services\Admin\NurseryManagementService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Use Case: Manage Nurseries
 */
class NurseryController extends Controller
{
    public function __construct(private readonly NurseryManagementService $service)
    {
    }

    /** GET /api/v1/admin/nurseries */
    public function index(ListNurseriesRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->list($request->filters()), AdminNurseryResource::class);
    }

    /** GET /api/v1/admin/nurseries/{nursery} */
    public function show(Nursery $nursery): JsonResponse
    {
        return ApiResponse::success(new AdminNurseryResource($this->service->details($nursery)));
    }

    /** PATCH /api/v1/admin/nurseries/{nursery}/status */
    public function updateStatus(UpdateStatusRequest $request, Nursery $nursery): JsonResponse
    {
        $nursery = $this->service->setStatus($request->user(), $nursery, $request->boolean('is_active'));

        return ApiResponse::success(
            new AdminNurseryResource($nursery),
            $request->boolean('is_active') ? 'Nursery activated successfully.' : 'Nursery deactivated successfully.'
        );
    }
}
