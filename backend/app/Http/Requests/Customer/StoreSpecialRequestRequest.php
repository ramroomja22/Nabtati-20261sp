<?php

namespace App\Http\Requests\Customer;

use App\Enums\SpecialRequestType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSpecialRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nursery_id' => ['required', 'integer'],
            'request_type' => ['required', Rule::enum(SpecialRequestType::class)],
            'details' => ['required', 'string', 'max:3000'],
            'location_address' => ['required', 'string', 'max:500'],
            'location_latitude' => ['nullable', 'required_with:location_longitude', 'numeric', 'between:-90,90'],
            'location_longitude' => ['nullable', 'required_with:location_latitude', 'numeric', 'between:-180,180'],
            'required_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }
}
