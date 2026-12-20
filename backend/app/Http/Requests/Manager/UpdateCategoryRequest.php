<?php

namespace App\Http\Requests\Manager;

use Illuminate\Support\Facades\Gate;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('category'));

        return true;
    }
}
