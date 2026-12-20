<?php

namespace App\Services\Garden;

use App\Enums\CareStatus;
use App\Models\CareReminder;
use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CareReminderService
{
    public function create(UserPlant $plant, array $data): CareReminder
    {
        $interval = (int) $data['interval_days'];

        return $plant->careReminders()->create([
            'care_type' => $data['care_type'],
            'interval_days' => $interval,
            'next_date' => $data['next_date'] ?? today()->addDays($interval)->toDateString(),
            'status' => CareStatus::Active,
        ])->load('userPlant');
    }

    public function update(CareReminder $reminder, array $data): CareReminder
    {
        $reminder->update($data);

        return $reminder->load('userPlant');
    }

    public function setStatus(CareReminder $reminder, CareStatus $status): CareReminder
    {
        $changes = ['status' => $status];

        if ($status === CareStatus::Active && $reminder->next_date->lt(today())) {
            $changes['next_date'] = today()->toDateString();
        }

        $reminder->update($changes);

        return $reminder->load('userPlant');
    }

    public function complete(CareReminder $reminder, ?string $notes): CareReminder
    {
        return DB::transaction(function () use ($reminder, $notes) {
            $locked = CareReminder::whereKey($reminder->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === CareStatus::Paused) {
                throw new ConflictHttpException('This reminder is paused. Resume it first.');
            }

            $locked->careLogs()->create([
                'user_plant_id' => $locked->user_plant_id,
                'care_type' => $locked->care_type,
                'performed_at' => now(),
                'notes' => $notes,
            ]);

            $locked->update(['next_date' => today()->addDays($locked->interval_days)->toDateString()]);

            return $locked->load('userPlant');
        });
    }

    public function delete(CareReminder $reminder): void
    {
        $reminder->delete();
    }

    public function upcoming(User $user, int $days): Collection
    {
        return CareReminder::query()
            ->with('userPlant')
            ->whereHas('userPlant', fn ($q) => $q->where('user_id', $user->id))
            ->where('status', CareStatus::Active->value)
            ->whereDate('next_date', '<=', today()->addDays($days))
            ->orderBy('next_date')
            ->orderBy('id')
            ->limit(100)
            ->get();
    }
}
