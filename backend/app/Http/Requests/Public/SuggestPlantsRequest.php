<?php

namespace App\Http\Requests\Public;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuggestPlantsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'light_level' => ['nullable', 'required_without_all:space_size,care_level', Rule::enum(LightLevel::class)],
            'space_size' => ['nullable', Rule::enum(SpaceSize::class)],
            'care_level' => ['nullable', Rule::enum(CareLevel::class)],
        ];
    }
}
