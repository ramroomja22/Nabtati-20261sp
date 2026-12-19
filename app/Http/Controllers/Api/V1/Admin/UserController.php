<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListUsersRequest;
use App\Http\Requests\Admin\UpdateStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Admin\UserManagementService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Use Case: Manage Users
 */
class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $service)
    {
    }

    /** GET /api/v1/admin/users */
    public function index(ListUsersRequest $request): JsonResponse
    {
        return ApiResponse::paginated($this->service->list($request->filters()), UserResource::class);
    }

    /** GET /api/v1/admin/users/{user} */
    public function show(User $user): JsonResponse
    {
        return ApiResponse::success(new UserResource($user->load(['role', 'nursery'])));
    }

    /** PATCH /api/v1/admin/users/{user}/status */
    public function updateStatus(UpdateStatusRequest $request, User $user): JsonResponse
    {
        $user = $this->service->setStatus($request->user(), $user, $request->boolean('is_active'));

        return ApiResponse::success(
            new UserResource($user),
            $user->is_active ? 'User activated successfully.' : 'User deactivated successfully.'
        );
    }
}
