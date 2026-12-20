<?php

namespace App\Http\Requests\Manager;

use App\Models\Product;
use Illuminate\Support\Facades\Gate;

/**
 * تعديل منتج: كل الحقول اختيارية، ونوع المنتج لا يتغير بعد إنشائه.
 */
class UpdateProductRequest extends StoreProductRequest
{
    /**
     * نتحقق من ملكية المنتج قبل التحقق من البيانات (منتج مشتل آخر = 404)
     */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->product());

        return true;
    }

    public function rules(): array
    {
        return [
            'product_type' => ['prohibited'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string', 'max:5000'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100000000'],
            'stock_quantity' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
            'package_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000'],
            'package_unit' => ['sometimes', 'nullable', 'string', 'max:20'],
            ...$this->relationRules($this->product()->product_type, partial: true),
        ];
    }

    private function product(): Product
    {
        return $this->route('product');
    }
}
