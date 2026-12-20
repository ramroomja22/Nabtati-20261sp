<?php

namespace App\Http\Requests\Common;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ?unread=1&per_page=
 */
class ListNotificationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'unread' => ['nullable', 'in:0,1,true,false'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
