<?php

namespace App\Http\Requests\Admin;

use App\Enums\KnowledgeCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveKnowledgeEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$required, 'string', 'max:255'],
            'content' => [$required, 'string', 'max:10000'],
            'category' => [$required, Rule::enum(KnowledgeCategory::class)],
        ];
    }
}
