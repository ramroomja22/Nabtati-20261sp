<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreSpecialRequestRequest;
use App\Http\Requests\Customer\UploadPaymentProofRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\SpecialRequestDetailResource;
use App\Http\Resources\SpecialRequestResource;
use App\Models\Quotation;
use App\Models\SpecialRequest;
use App\Services\Payments\PaymentService;
use App\Services\SpecialRequests\SpecialRequestService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SpecialRequestController extends Controller
{
    public function __construct(
        private readonly SpecialRequestService $requests,
        private readonly PaymentService $payments,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::paginated($this->requests->listForCustomer($request->user()), SpecialRequestResource::class);
    }

    public function store(StoreSpecialRequestRequest $request): JsonResponse
    {
        $specialRequest = $this->requests->submit($request->user(), $request->validated());

        return ApiResponse::created(new SpecialRequestDetailResource($specialRequest), 'Your request has been sent to the nursery.');
    }

    public function show(SpecialRequest $specialRequest): JsonResponse
    {
        Gate::authorize('view', $specialRequest);

        return ApiResponse::success(new SpecialRequestDetailResource($this->requests->details($specialRequest)));
    }

    public function acceptQuotation(SpecialRequest $specialRequest, Quotation $quotation): JsonResponse
    {
        Gate::authorize('view', $specialRequest);

        $specialRequest = $this->requests->acceptQuotation($specialRequest, $quotation);

        return ApiResponse::success(new SpecialRequestDetailResource($specialRequest), 'Quotation accepted. You can now upload the payment proof.');
    }

    public function pay(UploadPaymentProofRequest $request, SpecialRequest $specialRequest): JsonResponse
    {
        $payment = $this->payments->submitForSpecialRequest($specialRequest, $request->file('proof'));

        return ApiResponse::created(new PaymentResource($payment), 'Payment proof uploaded successfully. The nursery will review it soon.');
    }
}
