<?php

namespace App\Http\Requests\Public;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\ProductType;
use App\Enums\SpaceSize;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Use Cases: Browse Products + Search Products
 *
 * ?search=        بحث في اسم المنتج ووصفه واسم نوع النبات
 * &product_type=  plant | seeds | soil
 * &nursery_id=    &category_id=   &plant_type_id=
 * &min_price=     &max_price=
 * &in_stock=1     المتوفر فقط
 * &light_level=   &space_size=    &care_level=   (من الموسوعة)
 * &sort=          newest | price_asc | price_desc | name
 * &per_page=
 */
class BrowseProductsRequest extends FormRequest
{
    public const SORTS = ['newest', 'price_asc', 'price_desc', 'name'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'product_type' => ['nullable', Rule::enum(ProductType::class)],
            'nursery_id' => ['nullable', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'plant_type_id' => ['nullable', 'integer'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'gte:min_price'],
            'in_stock' => ['nullable', 'in:0,1,true,false'],
            'light_level' => ['nullable', Rule::enum(LightLevel::class)],
            'space_size' => ['nullable', Rule::enum(SpaceSize::class)],
            'care_level' => ['nullable', Rule::enum(CareLevel::class)],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): array
    {
        return [
            'search' => $this->validated('search'),
            'product_type' => $this->validated('product_type'),
            'nursery_id' => $this->validated('nursery_id'),
            'category_id' => $this->validated('category_id'),
            'plant_type_id' => $this->validated('plant_type_id'),
            'min_price' => $this->validated('min_price'),
            'max_price' => $this->validated('max_price'),
            'in_stock' => $this->boolean('in_stock'),
            'light_level' => $this->validated('light_level'),
            'space_size' => $this->validated('space_size'),
            'care_level' => $this->validated('care_level'),
            'sort' => $this->validated('sort') ?? 'newest',
            'per_page' => (int) ($this->validated('per_page') ?? 20),
        ];
    }
}
