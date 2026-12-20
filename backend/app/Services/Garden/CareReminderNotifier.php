<?php

namespace App\Services\Garden;

use App\Enums\CareStatus;
use App\Enums\NotificationType;
use App\Models\CareReminder;
use App\Services\Notifications\NotificationService;

class CareReminderNotifier
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    public function sendDue(): int
    {
        $sent = 0;

        CareReminder::query()
            ->with('userPlant.user')
            ->where('status', CareStatus::Active->value)
            ->whereDate('next_date', '<=', today())
            ->whereHas('userPlant.user', fn ($q) => $q->where('is_active', true))
            ->chunkById(200, function ($reminders) use (&$sent) {
                foreach ($reminders as $reminder) {
                    if ($this->alreadyNotifiedToday($reminder)) {
                        continue;
                    }

                    $this->notifications->send(
                        $reminder->userPlant->user,
                        NotificationType::CareReminder,
                        $this->message($reminder),
                        $reminder,
                    );

                    $sent++;
                }
            });

        return $sent;
    }

    private function alreadyNotifiedToday(CareReminder $reminder): bool
    {
        return $reminder->userPlant->user->notifications()
            ->where('related_type', 'care_reminder')
            ->where('related_id', $reminder->id)
            ->whereDate('created_at', today())
            ->exists();
    }

    private function message(CareReminder $reminder): string
    {
        $nickname = $reminder->userPlant->nickname;
        $action = $reminder->care_type->label();

        if ($reminder->next_date->lt(today())) {
            return sprintf('تأخر موعد %s نبتتك «%s» منذ %s', $action, $nickname, $reminder->next_date->toDateString());
        }

        return sprintf('حان اليوم موعد %s نبتتك «%s»', $action, $nickname);
    }
}
