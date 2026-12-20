<?php

namespace App\Models;

use App\Enums\SpecialRequestStatus;
use App\Enums\SpecialRequestType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpecialRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'nursery_id',
        'request_type',
        'details',
        'location_address',
        'location_latitude',
        'location_longitude',
        'required_date',
        'status',
        'total_price',
        'rejection_reason',
        'scheduled_start_at',
        'scheduled_end_at',
    ];

    protected function casts(): array
    {
        return [
            'request_type' => SpecialRequestType::class,
            'status' => SpecialRequestStatus::class,
            'location_latitude' => 'decimal:6',
            'location_longitude' => 'decimal:6',
            'required_date' => 'date',
            'total_price' => 'decimal:2',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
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
        return $this->hasMany(SpecialRequestItem::class);
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
