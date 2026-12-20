<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class UpdateSoilTypeRequest extends StoreSoilTypeRequest
{
    public function rules(): array
    {
        $rules = array_map(fn (array $fieldRules) => ['sometimes', ...$fieldRules], parent::rules());

        $rules['name'] = ['sometimes', 'required', 'string', 'max:255',
            Rule::unique('soil_types', 'name')->ignore($this->route('soil_type'))];

        return $rules;
    }
}
