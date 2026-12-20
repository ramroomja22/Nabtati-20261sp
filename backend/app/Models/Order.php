<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ReceiveType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * طلب شراء: تابع لعميل واحد ومشتل واحد
 */
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nursery_id',
        'status',
        'receive_type',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'delivery_fee',
        'arrangement_fee',
        'products_total',
        'total_price',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'receive_type' => ReceiveType::class,
            'delivery_latitude' => 'decimal:6',
            'delivery_longitude' => 'decimal:6',
            'delivery_fee' => 'decimal:2',
            'arrangement_fee' => 'decimal:2',
            'products_total' => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
