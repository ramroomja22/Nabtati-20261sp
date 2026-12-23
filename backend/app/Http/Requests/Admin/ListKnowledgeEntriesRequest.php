<?php

namespace App\Http\Requests\Admin;

use App\Enums\KnowledgeCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListKnowledgeEntriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category' => ['nullable', Rule::enum(KnowledgeCategory::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }
}
