<?php

namespace App\Services\Assistant;

use App\Models\KnowledgeBase;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class KnowledgeBaseService
{
    public function list(?string $category, ?string $search): LengthAwarePaginator
    {
        return KnowledgeBase::query()
            ->with('admin')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('content', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    public function create(User $admin, array $data): KnowledgeBase
    {
        return $admin->knowledgeBaseEntries()->create($data)->load('admin');
    }

    public function update(KnowledgeBase $entry, array $data): KnowledgeBase
    {
        $entry->update($data);

        return $entry->load('admin');
    }
}
