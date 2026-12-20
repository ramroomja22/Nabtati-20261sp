<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * صورة إثبات الدفع لا يراها إلا:
 * - العميل صاحب الطلب
 * - مسؤول المشتل الذي يتبع له الطلب
 */
class PaymentPolicy
{
    public function viewProof(User $user, Payment $payment): Response
    {
        $parent = $payment->order ?? $payment->specialRequest;

        $allowed = $parent && (
            (int) $parent->user_id === (int) $user->id
            || ($user->nursery && (int) $parent->nursery_id === (int) $user->nursery->id)
        );

        return $allowed ? Response::allow() : Response::denyAsNotFound('The requested resource was not found.');
    }
}
