<?php

namespace App\Http\Requests\Manager;

use App\Enums\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * فلاتر منتجات المشتل: ?search=&product_type=&category_id=&is_active=&low_stock=&per_page=
 */
class ListProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'product_type' => ['nullable', Rule::enum(ProductType::class)],
            'category_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'in:0,1,true,false'],
            'low_stock' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): array
    {
        return [
            'search' => $this->validated('search'),
            'product_type' => $this->validated('product_type'),
            'category_id' => $this->validated('category_id'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : null,
            'low_stock' => $this->boolean('low_stock'),
            'per_page' => (int) ($this->validated('per_page') ?? 15),
        ];
    }
}
