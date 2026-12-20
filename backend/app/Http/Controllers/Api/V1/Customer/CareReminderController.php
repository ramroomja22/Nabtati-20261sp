<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Garden\CompleteCareReminderRequest;
use App\Http\Requests\Garden\StoreCareReminderRequest;
use App\Http\Requests\Garden\UpcomingRemindersRequest;
use App\Http\Requests\Garden\UpdateCareReminderRequest;
use App\Http\Requests\Garden\UpdateCareReminderStatusRequest;
use App\Http\Resources\CareReminderResource;
use App\Models\CareReminder;
use App\Models\UserPlant;
use App\Services\Garden\CareReminderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CareReminderController extends Controller
{
    public function __construct(private readonly CareReminderService $reminders)
    {
    }

    public function upcoming(UpcomingRemindersRequest $request): JsonResponse
    {
        $reminders = $this->reminders->upcoming($request->user(), $request->days());

        return ApiResponse::success(CareReminderResource::collection($reminders));
    }

    public function store(StoreCareReminderRequest $request, UserPlant $plant): JsonResponse
    {
        $reminder = $this->reminders->create($plant, $request->validated());

        return ApiResponse::created(new CareReminderResource($reminder), 'Reminder created.');
    }

    public function update(UpdateCareReminderRequest $request, CareReminder $reminder): JsonResponse
    {
        $reminder = $this->reminders->update($reminder, $request->validated());

        return ApiResponse::success(new CareReminderResource($reminder), 'Reminder updated.');
    }

    public function updateStatus(UpdateCareReminderStatusRequest $request, CareReminder $reminder): JsonResponse
    {
        $reminder = $this->reminders->setStatus($reminder, $request->status());

        return ApiResponse::success(new CareReminderResource($reminder), 'Reminder status updated.');
    }

    public function complete(CompleteCareReminderRequest $request, CareReminder $reminder): JsonResponse
    {
        $reminder = $this->reminders->complete($reminder, $request->validated('notes'));

        return ApiResponse::success(new CareReminderResource($reminder), 'Care recorded. Next date has been scheduled.');
    }

    public function destroy(CareReminder $reminder): JsonResponse
    {
        Gate::authorize('manage', $reminder);

        $this->reminders->delete($reminder);

        return ApiResponse::success(null, 'Reminder deleted.');
    }
}
