<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('pay', $this->route('order') ?? $this->route('specialRequest'));

        return true;
    }

    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
