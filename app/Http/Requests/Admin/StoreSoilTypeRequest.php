<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSoilTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('soil_types', 'name')],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'composition' => ['required', 'string', 'max:2000'],
            'properties' => ['required', 'string', 'max:2000'],
            'ph_range' => ['required', 'string', 'max:50'],
            'drainage_info' => ['required', 'string', 'max:2000'],
            'use_info' => ['required', 'string', 'max:2000'],
        ];
    }
}
