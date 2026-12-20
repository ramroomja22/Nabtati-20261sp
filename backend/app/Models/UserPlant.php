<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserPlant extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plant_type_id',
        'nickname',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plantType(): BelongsTo
    {
        return $this->belongsTo(PlantType::class);
    }

    public function careReminders(): HasMany
    {
        return $this->hasMany(CareReminder::class);
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(CareLog::class);
    }

    public function inspections(): HasMany
    {
        return $this->hasMany(PlantInspection::class);
    }
}
