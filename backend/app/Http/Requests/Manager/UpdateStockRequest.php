<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * تعديل الكمية المتوفرة يدوياً (جرد، توريد جديد، تالف…)
 */
class UpdateStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('product'));

        return true;
    }

    public function rules(): array
    {
        return [
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
