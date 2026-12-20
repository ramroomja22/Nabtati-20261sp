<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * رفع صورة إثبات التحويل: form-data بحقل اسمه proof
 * (صورة jpg أو png أو webp، حتى 5MB)
 */
class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('pay', $this->route('order'));

        return true;
    }

    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
