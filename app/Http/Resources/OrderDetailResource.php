<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * تفاصيل الطلب: الملخص + المنتجات بأسعارها وقت الطلب + محاولات الدفع + تعليمات الدفع
 *
 * @mixin \App\Models\Order
 */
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

            'payments' => $this->payments->sortByDesc('id')->map(fn ($payment) => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'submitted_at' => $payment->submitted_at?->toIso8601String(),
                'reviewed_at' => $payment->reviewed_at?->toIso8601String(),
            ])->values(),

            // ماذا يفعل العميل ليدفع: يحوّل المبلغ لمحفظة المشتل ثم يرفع صورة الإثبات (الخطوة 10)
            'payment_instructions' => $awaitingPayment ? [
                'amount' => (float) $this->total_price,
                'wallet_name' => $this->nursery->wallet_name,
                'wallet_account' => $this->nursery->wallet_account,
            ] : null,
        ]);
    }
}
