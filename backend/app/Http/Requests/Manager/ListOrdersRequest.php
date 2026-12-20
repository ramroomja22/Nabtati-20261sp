<?php

namespace App\Http\Requests\Manager;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * طلبات المشتل: ?status=&search=&per_page=
 * search: رقم الطلب أو اسم العميل أو هاتفه
 */
class ListOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): array
    {
        return [
            'status' => $this->validated('status'),
            'search' => $this->validated('search'),
            'per_page' => (int) ($this->validated('per_page') ?? 15),
        ];
    }
}
