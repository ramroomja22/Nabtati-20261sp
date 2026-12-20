<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * مسؤول المشتل راجع إثبات الدفع (يُرسل للعميل)
 */
class PaymentReviewed
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Payment $payment)
    {
    }
}
