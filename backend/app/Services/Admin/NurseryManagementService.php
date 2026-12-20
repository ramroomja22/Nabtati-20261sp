<?php

namespace App\Services\Admin;

use App\Models\Nursery;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Use Case: Manage Nurseries (مدير النظام)
 * تفعيل المشتل = تفعيل حساب مسؤوله (users.is_active)
 */
class NurseryManagementService
{
    public function list(array $filters): LengthAwarePaginator
    {
        return Nursery::query()
            ->with('manager')
            ->withCount('products')
            ->when($filters['search'], function ($query, string $search) {
                $query->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhereHas('manager', fn ($m) => $m->where('email', 'like', "%{$search}%")));
            })
            ->when($filters['status'] === 'active', fn ($query) => $query->active())
            ->when($filters['status'] === 'inactive', fn ($query) => $query->whereHas('manager', fn ($m) => $m->where('is_active', false)))
            ->latest('id')
            ->paginate($filters['per_page'])
            ->withQueryString();
    }

    public function details(Nursery $nursery): Nursery
    {
        return $nursery->load('manager')->loadCount(['products', 'orders']);
    }

    /**
     * تفعيل مشتل (يظهر للعملاء ويستطيع مسؤوله الدخول) أو تعطيله (يختفي ويخرج مسؤوله من كل الأجهزة).
     */
    public function setStatus(User $admin, Nursery $nursery, bool $isActive): Nursery
    {
        $manager = $nursery->manager;
        $manager->update(['is_active' => $isActive]);

        if (! $isActive) {
            $manager->tokens()->delete();
        }

        Log::channel('security')->info($isActive ? 'Nursery activated' : 'Nursery deactivated', [
            'nursery_id' => $nursery->id,
            'manager_id' => $manager->id,
            'by_admin_id' => $admin->id,
        ]);

        return $this->details($nursery->fresh());
    }
}
