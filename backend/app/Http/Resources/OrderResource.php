<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Enums\ReceiveType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'nursery' => $this->whenLoaded('nursery', fn () => [
                'id' => $this->nursery->id,
                'name' => $this->nursery->name,
                'phone' => $this->nursery->phone,
            ]),
            'customer' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'phone' => $this->user->phone,
            ]),
            'receive_type' => $this->receive_type->value,
            'delivery' => $this->receive_type === ReceiveType::Delivery ? [
                'address' => $this->delivery_address,
                'latitude' => $this->delivery_latitude !== null ? (float) $this->delivery_latitude : null,
                'longitude' => $this->delivery_longitude !== null ? (float) $this->delivery_longitude : null,
            ] : null,
            'arrangement_requested' => (float) $this->arrangement_fee > 0,
            'products_total' => (float) $this->products_total,
            'delivery_fee' => (float) $this->delivery_fee,
            'arrangement_fee' => (float) $this->arrangement_fee,
            'total_price' => (float) $this->total_price,
            'items_count' => $this->whenCounted('items'),
            'can_cancel' => $this->status === OrderStatus::PendingConfirmation,
            'manager_actions' => $this->when($request->user()?->isNurseryManager() ?? false, fn () => [
                'next_statuses' => array_map(fn (OrderStatus $status) => $status->value, $this->status->nextSteps($this->receive_type)),
                'can_reject' => $this->status === OrderStatus::PendingConfirmation,
                'can_cancel' => $this->status->isCancellableByManager(),
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
