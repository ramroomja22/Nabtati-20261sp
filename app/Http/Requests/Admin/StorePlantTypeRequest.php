<?php

namespace App\Http\Requests\Admin;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlantTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'common_name' => ['required', 'string', 'max:255', Rule::unique('plant_types', 'common_name')],
            'scientific_name' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'watering_info' => ['required', 'string', 'max:2000'],
            'light_info' => ['required', 'string', 'max:2000'],
            'temperature_info' => ['required', 'string', 'max:2000'],
            'humidity_info' => ['required', 'string', 'max:2000'],
            'fertilizing_info' => ['required', 'string', 'max:2000'],
            'suitable_soil_info' => ['required', 'string', 'max:2000'],
            'light_level' => ['required', Rule::enum(LightLevel::class)],
            'space_size' => ['required', Rule::enum(SpaceSize::class)],
            'care_level' => ['required', Rule::enum(CareLevel::class)],
        ];
    }
}
