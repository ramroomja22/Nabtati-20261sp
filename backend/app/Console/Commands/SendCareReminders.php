<?php

namespace App\Console\Commands;

use App\Services\Garden\CareReminderNotifier;
use Illuminate\Console\Command;

class SendCareReminders extends Command
{
    protected $signature = 'care:send-reminders';

    protected $description = 'Send in-app notifications for care reminders that are due today or overdue';

    public function handle(CareReminderNotifier $notifier): int
    {
        $sent = $notifier->sendDue();

        $this->info("Care reminder notifications sent: {$sent}");

        return self::SUCCESS;
    }
}
