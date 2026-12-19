<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

/**
 * فلاتر تصفح المشاتل:
 * ?search=&delivery=1&arrangement=1&latitude=&longitude=&per_page=
 * إذا أُرسل موقع المستخدم (latitude + longitude) تُرتب المشاتل من الأقرب للأبعد.
 */
class BrowseNurseriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'delivery' => ['nullable', 'in:0,1,true,false'],
            'arrangement' => ['nullable', 'in:0,1,true,false'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): array
    {
        return [
            'search' => $this->validated('search'),
            'delivery' => $this->boolean('delivery'),
            'arrangement' => $this->boolean('arrangement'),
            'latitude' => $this->filled('latitude') ? (float) $this->validated('latitude') : null,
            'longitude' => $this->filled('longitude') ? (float) $this->validated('longitude') : null,
            'per_page' => (int) ($this->validated('per_page') ?? 15),
        ];
    }
}
