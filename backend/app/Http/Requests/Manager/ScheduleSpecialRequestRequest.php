<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ScheduleSpecialRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('specialRequest'));

        return true;
    }

    public function rules(): array
    {
        return [
            'start_at' => ['required', 'date_format:Y-m-d H:i', 'after:now'],
            'end_at' => ['required', 'date_format:Y-m-d H:i', 'after:start_at'],
        ];
    }
}
