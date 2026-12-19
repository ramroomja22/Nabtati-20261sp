<?php

namespace App\Models;

use App\Enums\CareType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * عملية عناية منفذة
 */
class CareLog extends Model
{
    protected $fillable = [
        'user_plant_id',
        'care_reminder_id',
        'care_type',
        'performed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'care_type' => CareType::class,
            'performed_at' => 'datetime',
        ];
    }

    public function userPlant(): BelongsTo
    {
        return $this->belongsTo(UserPlant::class);
    }

    public function careReminder(): BelongsTo
    {
        return $this->belongsTo(CareReminder::class);
    }
}
