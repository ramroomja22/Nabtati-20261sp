<?php

namespace App\Models;

use App\Enums\KnowledgeCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * مقالة في قاعدة معرفة المساعد (اسم الجدول مفرد: knowledge_base)
 */
class KnowledgeBase extends Model
{
    protected $table = 'knowledge_base';

    protected $fillable = [
        'admin_id',
        'title',
        'content',
        'category',
    ];

    protected function casts(): array
    {
        return [
            'category' => KnowledgeCategory::class,
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
