<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Use Case: Manage Profile
 */
class ProfileController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    /**
     * GET /api/v1/auth/me
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['role', 'nursery']);

        return ApiResponse::success(new UserResource($user));
    }

    /**
     * PUT /api/v1/auth/me
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile($request->user(), $request->validated());

        return ApiResponse::success(new UserResource($user), 'Profile updated successfully.');
    }

    /**
     * PUT /api/v1/auth/me/password
     */
    public function updatePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword(
            $request->user(),
            $request->validated('current_password'),
            $request->validated('password'),
        );

        return ApiResponse::success(null, 'Password changed successfully.');
    }
}
