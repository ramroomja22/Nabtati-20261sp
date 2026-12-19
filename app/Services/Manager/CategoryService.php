<?php

namespace App\Services\Manager;

use App\Models\Category;
use App\Models\Nursery;
use Illuminate\Database\Eloquent\Collection;

/**
 * فئات منتجات المشتل (جزء من Manage Product Catalog)
 */
class CategoryService
{
    public function list(Nursery $nursery): Collection
    {
        return $nursery->categories()->withCount('products')->orderBy('name')->get();
    }

    public function create(Nursery $nursery, string $name): Category
    {
        return $nursery->categories()->create(['name' => $name])->loadCount('products');
    }

    public function update(Category $category, string $name): Category
    {
        $category->update(['name' => $name]);

        return $category->loadCount('products');
    }

    /**
     * عند حذف فئة تبقى منتجاتها موجودة بدون فئة (category_id = null)
     */
    public function delete(Category $category): void
    {
        $category->delete();
    }
}
