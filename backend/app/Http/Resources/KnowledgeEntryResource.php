<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KnowledgeEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'category' => $this->category->value,
            'created_by' => $this->whenLoaded('admin', fn () => $this->admin?->name),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
