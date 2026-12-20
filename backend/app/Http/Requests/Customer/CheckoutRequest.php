<?php

namespace App\Http\Requests\Customer;

use App\Enums\ReceiveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * بيانات السلة عند المعاينة وعند إتمام الطلب (نفس الشكل للطلبين).
 *
 * {
 *   "items": [ {"product_id": 1, "quantity": 2}, {"product_id": 21, "quantity": 1} ],
 *   "receive_type": "delivery",                    // الطريقة الافتراضية لكل المشاتل
 *   "options": [                                   // اختياري: إعدادات خاصة لمشتل معين
 *     {"nursery_id": 3, "receive_type": "pickup", "arrangement_requested": true}
 *   ],
 *   "delivery_address": "دمشق - المزة",            // مطلوبة إذا كان هناك توصيل
 *   "delivery_latitude": 33.5138,
 *   "delivery_longitude": 36.2765
 * }
 */
class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],

            'receive_type' => ['required', Rule::enum(ReceiveType::class)],

            'options' => ['nullable', 'array', 'max:50'],
            'options.*.nursery_id' => ['required', 'integer', 'distinct'],
            'options.*.receive_type' => ['nullable', Rule::enum(ReceiveType::class)],
            'options.*.arrangement_requested' => ['nullable', 'boolean'],

            'delivery_address' => ['nullable', 'string', 'max:500'],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * إذا اختار العميل التوصيل لأي مشتل، يجب إرسال العنوان والموقع.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->wantsDelivery()) {
                return;
            }

            foreach (['delivery_address', 'delivery_latitude', 'delivery_longitude'] as $field) {
                if (blank($this->input($field))) {
                    $validator->errors()->add($field, "The {$field} field is required for delivery.");
                }
            }
        });
    }

    private function wantsDelivery(): bool
    {
        if ($this->input('receive_type') === ReceiveType::Delivery->value) {
            return true;
        }

        return collect((array) $this->input('options', []))
            ->contains(fn ($option) => ($option['receive_type'] ?? null) === ReceiveType::Delivery->value);
    }
}
