<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SendQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('specialRequest'));

        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'min:1', 'max:100000000'],
            'workers_count' => ['required', 'integer', 'min:1', 'max:100'],
            'duration' => ['required', 'string', 'max:100'],
            'details' => ['required', 'string', 'max:2000'],
        ];
    }
}
