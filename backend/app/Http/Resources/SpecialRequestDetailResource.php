<?php

namespace App\Http\Resources;

use App\Enums\PaymentStatus;
use App\Enums\SpecialRequestStatus;
use Illuminate\Http\Request;

class SpecialRequestDetailResource extends SpecialRequestResource
{
    public function toArray(Request $request): array
    {
        $awaitingPayment = $this->status === SpecialRequestStatus::QuotationAccepted
            && ! $this->payments->contains(fn ($p) => in_array($p->status, [PaymentStatus::PendingReview, PaymentStatus::Confirmed], true));

        return array_merge(parent::toArray($request), [
            'details' => $this->details,
            'location' => [
                'address' => $this->location_address,
                'latitude' => $this->location_latitude !== null ? (float) $this->location_latitude : null,
                'longitude' => $this->location_longitude !== null ? (float) $this->location_longitude : null,
            ],
            'items' => $this->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'name' => $item->product?->name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->values(),
            'quotations' => QuotationResource::collection($this->quotations->sortByDesc('id')->values()),
            'payments' => PaymentResource::collection($this->payments->sortByDesc('id')->values()),
            'payment_instructions' => $awaitingPayment ? [
                'amount' => (float) $this->total_price,
                'wallet_name' => $this->nursery->wallet_name,
                'wallet_account' => $this->nursery->wallet_account,
            ] : null,
            'rejection_reason' => $this->rejection_reason,
            'scheduled_start_at' => $this->scheduled_start_at?->format('Y-m-d H:i'),
            'scheduled_end_at' => $this->scheduled_end_at?->format('Y-m-d H:i'),
        ]);
    }
}
