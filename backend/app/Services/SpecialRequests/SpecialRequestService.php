<?php

namespace App\Services\SpecialRequests;

use App\Enums\QuotationStatus;
use App\Enums\SpecialRequestStatus;
use App\Events\SpecialRequestUpdated;
use App\Models\Nursery;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\SpecialRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SpecialRequestService
{
    public const DETAIL_RELATIONS = ['user', 'nursery', 'items.product', 'quotations', 'payments'];

    public function submit(User $customer, array $data): SpecialRequest
    {
        $nursery = Nursery::active()->find($data['nursery_id']);

        if (! $nursery) {
            throw new NotFoundHttpException('Nursery not found.');
        }

        $items = $data['items'] ?? [];

        $products = Product::query()
            ->visible()
            ->where('nursery_id', $nursery->id)
            ->whereIn('id', array_column($items, 'product_id'))
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($items)) {
            throw ValidationException::withMessages([
                'items' => ['Some products are not available in this nursery.'],
            ]);
        }

        $specialRequest = DB::transaction(function () use ($customer, $nursery, $data, $items, $products) {
            $specialRequest = $customer->specialRequests()->create([
                'nursery_id' => $nursery->id,
                'request_type' => $data['request_type'],
                'details' => $data['details'],
                'location_address' => $data['location_address'],
                'location_latitude' => $data['location_latitude'] ?? null,
                'location_longitude' => $data['location_longitude'] ?? null,
                'required_date' => $data['required_date'],
                'status' => SpecialRequestStatus::Submitted,
            ]);

            foreach ($items as $item) {
                $specialRequest->items()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $products[$item['product_id']]->price,
                ]);
            }

            return $specialRequest;
        });

        SpecialRequestUpdated::dispatch($specialRequest);

        return $this->details($specialRequest);
    }

    public function listForCustomer(User $customer): LengthAwarePaginator
    {
        return $customer->specialRequests()
            ->with('nursery')
            ->latest('id')
            ->paginate(15);
    }

    public function listForNursery(Nursery $nursery, ?string $status): LengthAwarePaginator
    {
        return $nursery->specialRequests()
            ->with('user')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();
    }

    public function details(SpecialRequest $specialRequest): SpecialRequest
    {
        return $specialRequest->load(self::DETAIL_RELATIONS);
    }

    public function acceptQuotation(SpecialRequest $specialRequest, Quotation $quotation): SpecialRequest
    {
        if ((int) $quotation->special_request_id !== (int) $specialRequest->id) {
            throw new NotFoundHttpException();
        }

        $specialRequest = DB::transaction(function () use ($specialRequest, $quotation) {
            $locked = SpecialRequest::whereKey($specialRequest->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== SpecialRequestStatus::QuotationSent || $quotation->status !== QuotationStatus::Sent) {
                throw new ConflictHttpException('This quotation can no longer be accepted.');
            }

            $quotation->update(['status' => QuotationStatus::Accepted]);

            $locked->update([
                'status' => SpecialRequestStatus::QuotationAccepted,
                'total_price' => $quotation->price,
            ]);

            return $locked;
        });

        SpecialRequestUpdated::dispatch($specialRequest);

        return $this->details($specialRequest);
    }
}
