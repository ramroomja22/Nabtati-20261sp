<?php

namespace App\Models;

use App\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * المشتل: تابع لمسؤول واحد (manager_id)، ويظهر للعملاء فقط إذا كان حساب مسؤوله مفعّلاً
 */
class Nursery extends Model
{
    use HasFactory;

    protected $fillable = [
        'manager_id',
        'name',
        'address',
        'latitude',
        'longitude',
        'phone',
        'store_status',
        'delivery_service_available',
        'delivery_base_fee',
        'delivery_fee_per_km',
        'arrangement_service_available',
        'arrangement_fee',
        'wallet_name',
        'wallet_account',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'store_status' => StoreStatus::class,
            'delivery_service_available' => 'boolean',
            'delivery_base_fee' => 'decimal:2',
            'delivery_fee_per_km' => 'decimal:2',
            'arrangement_service_available' => 'boolean',
            'arrangement_fee' => 'decimal:2',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function specialRequests(): HasMany
    {
        return $this->hasMany(SpecialRequest::class);
    }

    /**
     * المشاتل المفعّلة فقط: حساب المسؤول فعّال (is_active = true)
     * الاستخدام: Nursery::active()->get()
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('manager', fn (Builder $q) => $q->where('is_active', true));
    }
}
