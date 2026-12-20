<?php

namespace App\Http\Requests\Public;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * فلاتر الموسوعة: ?search=&light_level=&space_size=&care_level=&per_page=
 */
class ListPlantTypesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'light_level' => ['nullable', Rule::enum(LightLevel::class)],
            'space_size' => ['nullable', Rule::enum(SpaceSize::class)],
            'care_level' => ['nullable', Rule::enum(CareLevel::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): array
    {
        return [
            'search' => $this->validated('search'),
            'light_level' => $this->validated('light_level'),
            'space_size' => $this->validated('space_size'),
            'care_level' => $this->validated('care_level'),
            'per_page' => (int) ($this->validated('per_page') ?? 20),
        ];
    }
}
