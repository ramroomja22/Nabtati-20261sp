<?php

namespace App\Http\Controllers\Api\V1\Manager;

use App\Http\Requests\Manager\ListSpecialRequestsRequest;
use App\Http\Requests\Manager\RejectSpecialRequestRequest;
use App\Http\Requests\Manager\ScheduleSpecialRequestRequest;
use App\Http\Requests\Manager\SendQuotationRequest;
use App\Http\Resources\SpecialRequestDetailResource;
use App\Http\Resources\SpecialRequestResource;
use App\Models\Payment;
use App\Models\SpecialRequest;
use App\Services\Payments\PaymentReviewService;
use App\Services\SpecialRequests\ManagerSpecialRequestService;
use App\Services\SpecialRequests\SpecialRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SpecialRequestController extends ManagerController
{
    public function __construct(
        private readonly SpecialRequestService $requests,
        private readonly ManagerSpecialRequestService $manager,
        private readonly PaymentReviewService $reviews,
    ) {
    }

    public function index(ListSpecialRequestsRequest $request): JsonResponse
    {
        $requests = $this->requests->listForNursery($this->nursery($request), $request->validated('status'));

        return ApiResponse::paginated($requests, SpecialRequestResource::class);
    }

    public function show(SpecialRequest $specialRequest): JsonResponse
    {
        Gate::authorize('manage', $specialRequest);

        return ApiResponse::success(new SpecialRequestDetailResource($this->requests->details($specialRequest)));
    }

    public function reject(RejectSpecialRequestRequest $request, SpecialRequest $specialRequest): JsonResponse
    {
        $specialRequest = $this->manager->reject($specialRequest, $request->validated('reason'));

        return ApiResponse::success(new SpecialRequestDetailResource($specialRequest), 'Request rejected. The customer has been notified.');
    }

    public function sendQuotation(SendQuotationRequest $request, SpecialRequest $specialRequest): JsonResponse
    {
        $specialRequest = $this->manager->sendQuotation($specialRequest, $request->validated());

        return ApiResponse::success(new SpecialRequestDetailResource($specialRequest), 'Quotation sent to the customer.');
    }

    public function schedule(ScheduleSpecialRequestRequest $request, SpecialRequest $specialRequest): JsonResponse
    {
        $specialRequest = $this->manager->schedule($specialRequest, $request->validated('start_at'), $request->validated('end_at'));

        return ApiResponse::success(new SpecialRequestDetailResource($specialRequest), 'Execution scheduled. The customer has been notified.');
    }

    public function complete(SpecialRequest $specialRequest): JsonResponse
    {
        Gate::authorize('manage', $specialRequest);

        return ApiResponse::success(
            new SpecialRequestDetailResource($this->manager->complete($specialRequest)),
            'Request marked as completed.'
        );
    }

    public function confirmPayment(Request $request, SpecialRequest $specialRequest, Payment $payment): JsonResponse
    {
        return $this->reviewPayment($request, $specialRequest, $payment, true);
    }

    public function requestResubmit(Request $request, SpecialRequest $specialRequest, Payment $payment): JsonResponse
    {
        return $this->reviewPayment($request, $specialRequest, $payment, false);
    }

    private function reviewPayment(Request $request, SpecialRequest $specialRequest, Payment $payment, bool $approved): JsonResponse
    {
        Gate::authorize('manage', $specialRequest);

        if ((int) $payment->special_request_id !== (int) $specialRequest->id) {
            throw new NotFoundHttpException();
        }

        $this->reviews->reviewSpecialRequestPayment($payment, $request->user(), $approved);

        return ApiResponse::success(
            new SpecialRequestDetailResource($this->requests->details($specialRequest->fresh())),
            $approved ? 'Payment confirmed. You can now schedule the execution.' : 'The customer has been asked to upload a new payment proof.'
        );
    }
}
