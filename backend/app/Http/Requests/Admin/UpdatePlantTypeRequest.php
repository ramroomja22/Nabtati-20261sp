<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdatePlantTypeRequest extends StorePlantTypeRequest
{
    public function rules(): array
    {
        $rules = array_map(fn (array $fieldRules) => ['sometimes', ...$fieldRules], parent::rules());

        $rules['common_name'] = ['sometimes', 'required', 'string', 'max:255',
            Rule::unique('plant_types', 'common_name')->ignore($this->route('plant_type'))];

        return $rules;
    }
}
