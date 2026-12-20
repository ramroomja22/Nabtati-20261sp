<?php

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * عرض سعر لطلب خاص
 */
class Quotation extends Model
{
    protected $fillable = [
        'special_request_id',
        'price',
        'workers_count',
        'duration',
        'details',
        'status',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'workers_count' => 'integer',
            'status' => QuotationStatus::class,
            'sent_at' => 'datetime',
        ];
    }

    public function specialRequest(): BelongsTo
    {
        return $this->belongsTo(SpecialRequest::class);
    }
}
