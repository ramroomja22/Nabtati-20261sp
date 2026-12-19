<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * فلاتر قائمة المستخدمين: ?search=&role=&is_active=&per_page=
 */
class ListUsersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(RoleName::class)],
            'is_active' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** الفلاتر بعد التحويل للأنواع الصحيحة */
    public function filters(): array
    {
        return [
            'search' => $this->validated('search'),
            'role' => $this->validated('role'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : null,
            'per_page' => (int) ($this->validated('per_page') ?? 15),
        ];
    }
}
