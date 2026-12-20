<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Use Case: Manage Users (مدير النظام)
 */
class UserManagementService
{
    public function list(array $filters): LengthAwarePaginator
    {
        return User::query()
            ->with(['role', 'nursery'])
            ->when($filters['search'], function ($query, string $search) {
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%"));
            })
            ->when($filters['role'], fn ($query, string $role) => $query->whereHas('role', fn ($q) => $q->where('name', $role)))
            ->when($filters['is_active'] !== null, fn ($query) => $query->where('is_active', $filters['is_active']))
            ->latest('id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    /**
     * تفعيل أو تعطيل حساب.
     * عند التعطيل تُحذف كل الـ Tokens فيخرج المستخدم من كل أجهزته فوراً.
     */
    public function setStatus(User $admin, User $target, bool $isActive): User
    {
        if ($admin->is($target)) {
            throw ValidationException::withMessages([
                'is_active' => ['You cannot change the status of your own account.'],
            ]);
        }

        $target->update(['is_active' => $isActive]);

        if (! $isActive) {
            $target->tokens()->delete();
        }

        Log::channel('security')->info($isActive ? 'User activated' : 'User deactivated', [
            'user_id' => $target->id,
            'by_admin_id' => $admin->id,
        ]);

        return $target->fresh(['role', 'nursery']);
    }
}
