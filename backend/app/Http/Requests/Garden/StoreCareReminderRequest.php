<?php

namespace App\Http\Requests\Garden;

use App\Enums\CareType;
use App\Models\UserPlant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreCareReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->plant());

        return true;
    }

    public function rules(): array
    {
        return [
            'care_type' => [
                'required',
                Rule::enum(CareType::class),
                Rule::unique('care_reminders', 'care_type')
                    ->where('user_plant_id', $this->plant()->id)
                    ->whereNot('care_type', CareType::Other->value),
            ],
            'interval_days' => ['required', 'integer', 'min:1', 'max:365'],
            'next_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'care_type.unique' => 'This plant already has a reminder of this type.',
        ];
    }

    public function plant(): UserPlant
    {
        return $this->route('plant');
    }
}
