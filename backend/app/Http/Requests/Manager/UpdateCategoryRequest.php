<?php

namespace App\Http\Requests\Manager;

use Illuminate\Support\Facades\Gate;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    /** فئة مشتل آخر = 404 قبل أي تحقق من البيانات */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('category'));

        return true;
    }
}
