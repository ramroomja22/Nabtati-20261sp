<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderDetailResource extends OrderResource
{
    public function toArray(Request $request): array
    {
        $awaitingPayment = $this->status === OrderStatus::PendingConfirmation
            && ! $this->payments->contains(fn ($p) => in_array($p->status, [PaymentStatus::PendingReview, PaymentStatus::Confirmed], true));

        return array_merge(parent::toArray($request), [
            'items' => $this->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'name' => $item->product?->name,
                'image_url' => $item->product?->image_path ? Storage::disk('public')->url($item->product->image_path) : null,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => round((float) $item->unit_price * $item->quantity, 2),
            ])->values(),

            'payments' => PaymentResource::collection($this->payments->sortByDesc('id')->values()),

            'payment_instructions' => $awaitingPayment ? [
                'amount' => (float) $this->total_price,
                'wallet_name' => $this->nursery->wallet_name,
                'wallet_account' => $this->nursery->wallet_account,
            ] : null,
        ]);
    }
}
