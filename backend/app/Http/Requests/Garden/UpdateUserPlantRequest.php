<?php

namespace App\Http\Requests\Garden;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateUserPlantRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', $this->route('plant'));

        return true;
    }

    public function rules(): array
    {
        return [
            'nickname' => ['sometimes', 'required', 'string', 'max:100'],
            'plant_type_id' => ['sometimes', 'nullable', 'integer', 'exists:plant_types,id'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
