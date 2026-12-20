<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\Nursery;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BrowseService
{
    private const PRODUCT_LIST_RELATIONS = ['nursery', 'category', 'plantType', 'soilType'];

    public function listNurseries(array $filters): LengthAwarePaginator
    {
        $query = Nursery::query()->active();

        if ($filters['latitude'] !== null && $filters['longitude'] !== null) {
            $query->select('nurseries.*')
                ->selectRaw(
                    '(6371 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(latitude))))) AS distance_km',
                    [$filters['latitude'], $filters['longitude'], $filters['latitude']]
                )
                ->orderBy('distance_km');
        } else {
            $query->orderBy('name');
        }

        return $query
            ->withCount(['products' => fn (Builder $q) => $q->where('is_active', true)])
            ->when($filters['search'], fn ($q, string $search) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")))
            ->when($filters['delivery'], fn ($q) => $q->where('delivery_service_available', true))
            ->when($filters['arrangement'], fn ($q) => $q->where('arrangement_service_available', true))
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function findNursery(int $id): Nursery
    {
        return Nursery::query()
            ->active()
            ->withCount([
                'products' => fn (Builder $q) => $q->where('is_active', true),
                'categories',
            ])
            ->findOrFail($id);
    }

    public function nurseryCategories(Nursery $nursery): Collection
    {
        return $nursery->categories()
            ->withCount(['products' => fn (Builder $q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();
    }

    public function listProducts(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->visible()
            ->with(self::PRODUCT_LIST_RELATIONS)
            ->when($filters['search'], fn ($q, string $search) => $q->where(fn ($w) => $w
                ->where('products.name', 'like', "%{$search}%")
                ->orWhere('products.description', 'like', "%{$search}%")
                ->orWhereHas('plantType', fn ($p) => $p->where('common_name', 'like', "%{$search}%"))))
            ->when($filters['product_type'], fn ($q, $v) => $q->where('product_type', $v))
            ->when($filters['nursery_id'], fn ($q, $v) => $q->where('nursery_id', $v))
            ->when($filters['category_id'], fn ($q, $v) => $q->where('category_id', $v))
            ->when($filters['plant_type_id'], fn ($q, $v) => $q->where('plant_type_id', $v))
            ->when($filters['min_price'] !== null, fn ($q) => $q->where('price', '>=', $filters['min_price']))
            ->when($filters['max_price'] !== null, fn ($q) => $q->where('price', '<=', $filters['max_price']))
            ->when($filters['in_stock'], fn ($q) => $q->where('stock_quantity', '>', 0))
            ->when($filters['light_level'], fn ($q, $v) => $q->whereHas('plantType', fn ($p) => $p->where('light_level', $v)))
            ->when($filters['space_size'], fn ($q, $v) => $q->whereHas('plantType', fn ($p) => $p->where('space_size', $v)))
            ->when($filters['care_level'], fn ($q, $v) => $q->whereHas('plantType', fn ($p) => $p->where('care_level', $v)));

        match ($filters['sort']) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->latest('id'),
        };

        return $query->paginate($filters['per_page'])->withQueryString();
    }

    public function findProduct(int $id): Product
    {
        return Product::query()
            ->visible()
            ->with([...self::PRODUCT_LIST_RELATIONS, 'seedDetail.germinationSoil'])
            ->findOrFail($id);
    }
}
