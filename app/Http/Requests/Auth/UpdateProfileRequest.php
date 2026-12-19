<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * تعديل الملف الشخصي: كل الحقول اختيارية، يُعدَّل فقط ما يُرسل.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^[0-9+\s-]{7,20}$/'],
            'default_latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90', 'required_with:default_longitude'],
            'default_longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180', 'required_with:default_latitude'],
            'default_delivery_address' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
