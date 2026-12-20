<?php

namespace App\Services\SpecialRequests;

use App\Enums\PaymentStatus;
use App\Enums\QuotationStatus;
use App\Enums\SpecialRequestStatus;
use App\Events\SpecialRequestUpdated;
use App\Models\SpecialRequest;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ManagerSpecialRequestService
{
    public function reject(SpecialRequest $specialRequest, string $reason): SpecialRequest
    {
        return $this->change($specialRequest, function (SpecialRequest $locked) use ($reason) {
            if (! $locked->status->canReceiveQuotation()) {
                throw new ConflictHttpException('This request can no longer be rejected.');
            }

            $locked->quotations()->where('status', QuotationStatus::Sent)->update(['status' => QuotationStatus::Cancelled]);

            $locked->update([
                'status' => SpecialRequestStatus::Rejected,
                'rejection_reason' => $reason,
            ]);
        });
    }

    public function sendQuotation(SpecialRequest $specialRequest, array $data): SpecialRequest
    {
        return $this->change($specialRequest, function (SpecialRequest $locked) use ($data) {
            if (! $locked->status->canReceiveQuotation()) {
                throw new ConflictHttpException('A quotation cannot be sent for this request now.');
            }

            $locked->quotations()->where('status', QuotationStatus::Sent)->update(['status' => QuotationStatus::Cancelled]);

            $locked->quotations()->create([
                ...$data,
                'status' => QuotationStatus::Sent,
                'sent_at' => now(),
            ]);

            $locked->update(['status' => SpecialRequestStatus::QuotationSent]);
        });
    }

    public function schedule(SpecialRequest $specialRequest, string $startAt, string $endAt): SpecialRequest
    {
        return $this->change($specialRequest, function (SpecialRequest $locked) use ($startAt, $endAt) {
            if ($locked->status !== SpecialRequestStatus::QuotationAccepted) {
                throw new ConflictHttpException('Only requests with an accepted quotation can be scheduled.');
            }

            if (! $locked->payments()->where('status', PaymentStatus::Confirmed)->exists()) {
                throw new ConflictHttpException('Confirm the customer payment before scheduling.');
            }

            $locked->update([
                'status' => SpecialRequestStatus::Scheduled,
                'scheduled_start_at' => $startAt,
                'scheduled_end_at' => $endAt,
            ]);
        });
    }

    public function complete(SpecialRequest $specialRequest): SpecialRequest
    {
        return $this->change($specialRequest, function (SpecialRequest $locked) {
            if ($locked->status !== SpecialRequestStatus::Scheduled) {
                throw new ConflictHttpException('Only scheduled requests can be completed.');
            }

            $locked->update(['status' => SpecialRequestStatus::Completed]);
        });
    }

    private function change(SpecialRequest $specialRequest, callable $callback): SpecialRequest
    {
        $locked = DB::transaction(function () use ($specialRequest, $callback) {
            $locked = SpecialRequest::whereKey($specialRequest->id)->lockForUpdate()->firstOrFail();

            $callback($locked);

            return $locked;
        });

        SpecialRequestUpdated::dispatch($locked);

        return $locked->load(SpecialRequestService::DETAIL_RELATIONS);
    }
}
