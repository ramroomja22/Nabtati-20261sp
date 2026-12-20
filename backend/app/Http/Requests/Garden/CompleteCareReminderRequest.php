<?php

namespace App\Http\Requests\Garden;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CompleteCareReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('reminder'));

        return true;
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
