<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * منتج تابع لمشتل واحد (نبات أو بذور أو تربة)
 */
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'category_id',
        'product_type',
        'plant_type_id',
        'soil_type_id',
        'name',
        'description',
        'price',
        'stock_quantity',
        'image_path',
        'package_amount',
        'package_unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'package_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function plantType(): BelongsTo
    {
        return $this->belongsTo(PlantType::class);
    }

    public function soilType(): BelongsTo
    {
        return $this->belongsTo(SoilType::class);
    }

    public function seedDetail(): HasOne
    {
        return $this->hasOne(SeedDetail::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * المنتجات التي يراها العملاء والزوار فقط:
     * المنتج ظاهر (is_active) ومشتله مفعّل (حساب مسؤوله مفعّل).
     * الاستخدام: Product::visible()->get()
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query
            ->where('products.is_active', true)
            ->whereHas('nursery', fn (Builder $q) => $q->active());
    }
}
