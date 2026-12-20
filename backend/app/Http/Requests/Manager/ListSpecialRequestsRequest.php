<?php

namespace App\Http\Requests\Manager;

use App\Enums\SpecialRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListSpecialRequestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(SpecialRequestStatus::class)],
        ];
    }
}
