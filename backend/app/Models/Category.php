<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * فئة منتجات خاصة بمشتل واحد
 */
class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'name',
    ];

    public function nursery(): BelongsTo
    {
        return $this->belongsTo(Nursery::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
