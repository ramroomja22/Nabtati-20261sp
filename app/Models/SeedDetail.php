<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تفاصيل البذور: علاقة 1 إلى 1 مع المنتج، والمفتاح الأساسي هو product_id
 */
class SeedDetail extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    protected $fillable = [
        'product_id',
        'germination_soil_id',
        'sowing_instructions',
        'planting_season',
        'germination_days',
        'germination_care',
    ];

    protected function casts(): array
    {
        return [
            'germination_days' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function germinationSoil(): BelongsTo
    {
        return $this->belongsTo(SoilType::class, 'germination_soil_id');
    }
}
