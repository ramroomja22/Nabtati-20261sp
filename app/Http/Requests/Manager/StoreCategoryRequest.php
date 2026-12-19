<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * اسم الفئة لا يتكرر داخل نفس المشتل (ويمكن أن يتكرر بين مشاتل مختلفة)
 */
class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('categories', 'name')
                    ->where('nursery_id', $this->user()->nursery?->id)
                    ->ignore($this->route('category')),
            ],
        ];
    }
}
