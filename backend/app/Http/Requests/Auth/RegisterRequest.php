<?php

namespace App\Http\Requests\Auth;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * التحقق من بيانات إنشاء حساب جديد.
 * account_type: customer أو nursery_manager
 * مسؤول المشتل يرسل بيانات مشتله داخل الحقل nursery.
 */
class RegisterRequest extends FormRequest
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
        $isManager = $this->input('account_type') === RoleName::NurseryManager->value;

        return [
            'account_type' => ['required', Rule::in([RoleName::Customer->value, RoleName::NurseryManager->value])],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'phone' => [$isManager ? 'required' : 'nullable', 'string', 'regex:/^[0-9+\s-]{7,20}$/'],

            // بيانات المشتل: مطلوبة فقط لمسؤول المشتل
            'nursery' => [$isManager ? 'required' : 'prohibited', 'array'],
            'nursery.name' => ['required_if:account_type,nursery_manager', 'string', 'max:255'],
            'nursery.address' => ['required_if:account_type,nursery_manager', 'string', 'max:500'],
            'nursery.latitude' => ['required_if:account_type,nursery_manager', 'numeric', 'between:-90,90'],
            'nursery.longitude' => ['required_if:account_type,nursery_manager', 'numeric', 'between:-180,180'],
            'nursery.phone' => ['required_if:account_type,nursery_manager', 'string', 'regex:/^[0-9+\s-]{7,20}$/'],
            'nursery.wallet_name' => ['required_if:account_type,nursery_manager', 'string', 'max:100'],
            'nursery.wallet_account' => ['required_if:account_type,nursery_manager', 'string', 'max:100'],
        ];
    }
}
