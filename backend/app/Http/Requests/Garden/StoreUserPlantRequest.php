<?php

namespace App\Http\Requests\Garden;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserPlantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nickname' => ['required', 'string', 'max:100'],
            'plant_type_id' => ['nullable', 'integer', 'exists:plant_types,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
