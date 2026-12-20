<?php

namespace App\Models;

use App\Enums\CareLevel;
use App\Enums\LightLevel;
use App\Enums\SpaceSize;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * نوع نبات في الموسوعة (يديره مدير النظام)
 */
class PlantType extends Model
{
    use HasFactory;

    protected $fillable = [
        'common_name',
        'scientific_name',
        'description',
        'watering_info',
        'light_info',
        'temperature_info',
        'humidity_info',
        'fertilizing_info',
        'suitable_soil_info',
        'light_level',
        'space_size',
        'care_level',
    ];

    protected function casts(): array
    {
        return [
            'light_level' => LightLevel::class,
            'space_size' => SpaceSize::class,
            'care_level' => CareLevel::class,
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function userPlants(): HasMany
    {
        return $this->hasMany(UserPlant::class);
    }
}
