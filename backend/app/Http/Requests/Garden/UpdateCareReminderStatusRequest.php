<?php

namespace App\Http\Requests\Garden;

use App\Enums\CareStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateCareReminderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('reminder'));

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(CareStatus::class)],
        ];
    }

    public function status(): CareStatus
    {
        return CareStatus::from($this->validated('status'));
    }
}
