<?php

namespace App\Http\Requests\Manager;

use App\Enums\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
            'package_amount' => ['nullable', 'numeric', 'min:0', 'max:100000', 'required_with:package_unit'],
            'package_unit' => ['nullable', 'string', 'max:20', 'required_with:package_amount'],
            ...$this->relationRules(),
        ];
    }

    protected function relationRules(?ProductType $type = null, bool $partial = false): array
    {
        $type ??= ProductType::tryFrom((string) $this->input('product_type'));
        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'category_id' => ['nullable', 'integer',
                Rule::exists('categories', 'id')->where('nursery_id', $this->user()->nursery?->id)],

            'plant_type_id' => $type === ProductType::Soil
                ? ['prohibited']
                : [...$required, 'integer', Rule::exists('plant_types', 'id')],

            'soil_type_id' => $type === ProductType::Soil
                ? [...$required, 'integer', Rule::exists('soil_types', 'id')]
                : ['prohibited'],

            'seed_details' => $type === ProductType::Seeds
                ? [...$required, 'array']
                : ['prohibited'],
            'seed_details.sowing_instructions' => ['required_with:seed_details', 'string', 'max:2000'],
            'seed_details.planting_season' => ['required_with:seed_details', 'string', 'max:100'],
            'seed_details.germination_days' => ['required_with:seed_details', 'integer', 'min:1', 'max:365'],
            'seed_details.germination_care' => ['required_with:seed_details', 'string', 'max:2000'],
            'seed_details.germination_soil_id' => ['nullable', 'integer', Rule::exists('soil_types', 'id')],
        ];
    }
}
