<?php

namespace App\Http\Requests\Inspections;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlantInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'user_plant_id' => [
                'nullable',
                'integer',
                Rule::exists('user_plants', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }
}
