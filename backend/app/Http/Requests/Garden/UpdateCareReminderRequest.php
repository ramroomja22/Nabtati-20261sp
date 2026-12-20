<?php

namespace App\Http\Requests\Garden;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateCareReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('reminder'));

        return true;
    }

    public function rules(): array
    {
        return [
            'interval_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:365'],
            'next_date' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }
}
