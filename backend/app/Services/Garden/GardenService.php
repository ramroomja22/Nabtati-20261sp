<?php

namespace App\Services\Garden;

use App\Enums\CareStatus;
use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class GardenService
{
    public function list(User $user): LengthAwarePaginator
    {
        return $user->userPlants()
            ->with('plantType')
            ->withCount(['careReminders as active_reminders_count' => fn ($q) => $q->where('status', CareStatus::Active->value)])
            ->withMin(['careReminders as next_care_date' => fn ($q) => $q->where('status', CareStatus::Active->value)], 'next_date')
            ->latest('id')
            ->paginate(20);
    }

    public function details(UserPlant $plant): UserPlant
    {
        return $plant->load([
            'plantType',
            'careReminders' => fn ($q) => $q->orderBy('next_date'),
            'careLogs' => fn ($q) => $q->latest('performed_at')->latest('id')->limit(10),
        ]);
    }

    public function create(User $user, array $data): UserPlant
    {
        return $this->details($user->userPlants()->create($data));
    }

    public function update(UserPlant $plant, array $data): UserPlant
    {
        $plant->update($data);

        return $this->details($plant);
    }

    public function delete(UserPlant $plant): void
    {
        $plant->delete();
    }

    public function logs(UserPlant $plant): LengthAwarePaginator
    {
        return $plant->careLogs()
            ->latest('performed_at')
            ->latest('id')
            ->paginate(20);
    }
}
