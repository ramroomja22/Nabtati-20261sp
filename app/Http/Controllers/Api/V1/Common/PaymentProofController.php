<?php

namespace App\Http\Controllers\Api\V1\Common;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * عرض صورة إثبات الدفع (محمية): لصاحب الطلب ولمسؤول المشتل فقط
 */
class PaymentProofController extends Controller
{
    /** GET /api/v1/payments/{payment}/proof */
    public function show(Payment $payment): StreamedResponse
    {
        Gate::authorize('viewProof', $payment);

        $disk = Storage::disk(PaymentService::PROOF_DISK);

        if (! $disk->exists($payment->proof_path)) {
            throw new NotFoundHttpException();
        }

        return $disk->response($payment->proof_path);
    }
}
