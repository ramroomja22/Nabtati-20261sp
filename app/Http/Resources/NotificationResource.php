<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * إشعار داخل التطبيق.
 * related: العنصر المرتبط (مثلاً {"type": "order", "id": 12}) ليفتح التطبيق الشاشة المناسبة.
 *
 * @mixin \App\Models\Notification
 */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type?->value,
            'message' => $this->message,
            'related' => $this->related_type ? [
                'type' => $this->related_type,
                'id' => $this->related_id,
            ] : null,
            'is_read' => $this->is_read,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
