<?php

namespace App\Models;

use App\Enums\CareStatus;
use App\Enums\CareType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_plant_id',
        'care_type',
        'interval_days',
        'next_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'care_type' => CareType::class,
            'interval_days' => 'integer',
            'next_date' => 'date',
            'status' => CareStatus::class,
        ];
    }

    public function userPlant(): BelongsTo
    {
        return $this->belongsTo(UserPlant::class);
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(CareLog::class);
    }
}
