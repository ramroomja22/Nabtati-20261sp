<?php

namespace App\Http\Requests\Manager;

use App\Enums\StoreStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Use Case: Manage Nursery Service Settings
 * حالة المتجر، التوصيل ورسومه، خدمة الترتيب ورسومها، بيانات المحفظة.
 */
class UpdateNurserySettingsRequest extends FormRequest
{
    private const MAX_FEE = 10000000;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'store_status' => ['sometimes', 'required', Rule::enum(StoreStatus::class)],
            'delivery_service_available' => ['sometimes', 'required', 'boolean'],
            'delivery_base_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:'.self::MAX_FEE],
            'delivery_fee_per_km' => ['sometimes', 'required', 'numeric', 'min:0', 'max:'.self::MAX_FEE],
            'arrangement_service_available' => ['sometimes', 'required', 'boolean'],
            'arrangement_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:'.self::MAX_FEE],
            'wallet_name' => ['sometimes', 'required', 'string', 'max:100'],
            'wallet_account' => ['sometimes', 'required', 'string', 'max:100'],
        ];
    }
}
