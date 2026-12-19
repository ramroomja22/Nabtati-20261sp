<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * نوع تربة في الموسوعة (يديره مدير النظام)
 */
class SoilType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'scientific_name',
        'composition',
        'properties',
        'ph_range',
        'drainage_info',
        'use_info',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function germinationSeeds(): HasMany
    {
        return $this->hasMany(SeedDetail::class, 'germination_soil_id');
    }
}
