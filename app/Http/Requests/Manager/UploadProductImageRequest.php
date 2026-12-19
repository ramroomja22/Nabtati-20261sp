<?php

namespace App\Http\Requests\Manager;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * رفع صورة منتج: jpg أو png أو webp، حتى 5MB
 * يُرسل كـ form-data بحقل اسمه image
 */
class UploadProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('product'));

        return true;
    }

    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
