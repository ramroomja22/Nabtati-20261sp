<?php

namespace App\Events;

use App\Models\Payment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * العميل رفع إثبات دفع (يُرسل لمسؤول المشتل)
 */
class PaymentSubmitted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Payment $payment)
    {
    }
}
