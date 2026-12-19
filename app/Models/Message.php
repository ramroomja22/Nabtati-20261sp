<?php

namespace App\Models;

use App\Enums\MessageSender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * رسالة داخل محادثة
 */
class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender',
        'content',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sender' => MessageSender::class,
            'sent_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
