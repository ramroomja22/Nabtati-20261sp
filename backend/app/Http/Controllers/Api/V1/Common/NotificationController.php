<?php

namespace App\Http\Controllers\Api\V1\Common;

use App\Http\Controllers\Controller;
use App\Http\Requests\Common\ListNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Services\Notifications\NotificationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $service)
    {
    }

    public function index(ListNotificationsRequest $request): JsonResponse
    {
        $notifications = $this->service->list(
            $request->user(),
            $request->boolean('unread'),
            (int) ($request->validated('per_page') ?? 20),
        );

        return ApiResponse::paginated($notifications, NotificationResource::class);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return ApiResponse::success(['unread_count' => $this->service->unreadCount($request->user())]);
    }

    public function markAsRead(Notification $notification): JsonResponse
    {
        Gate::authorize('update', $notification);

        return ApiResponse::success(
            new NotificationResource($this->service->markAsRead($notification)),
            'Notification marked as read.'
        );
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $count = $this->service->markAllAsRead($request->user());

        return ApiResponse::success(['marked_count' => $count], 'All notifications marked as read.');
    }
}
