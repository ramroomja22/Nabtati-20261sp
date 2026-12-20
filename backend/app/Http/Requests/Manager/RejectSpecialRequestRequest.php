<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class RejectSpecialRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('specialRequest'));

        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
