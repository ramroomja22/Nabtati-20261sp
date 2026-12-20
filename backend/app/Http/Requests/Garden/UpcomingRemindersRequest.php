<?php

namespace App\Http\Requests\Garden;

use Illuminate\Foundation\Http\FormRequest;

class UpcomingRemindersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'days' => ['nullable', 'integer', 'min:0', 'max:60'],
        ];
    }

    public function days(): int
    {
        return (int) ($this->validated('days') ?? 7);
    }
}
