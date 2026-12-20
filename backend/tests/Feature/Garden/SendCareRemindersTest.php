<?php

namespace Tests\Feature\Garden;

use App\Models\CareReminder;
use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SendCareRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_notifies_due_and_overdue_reminders_once_per_day(): void
    {
        $customer = User::factory()->create();
        $plant = UserPlant::factory()->for($customer)->create(['nickname' => 'ريحان البلكون']);

        $today = CareReminder::factory()->for($plant)->dueIn(0)->create();
        CareReminder::factory()->for($plant)->dueIn(-3)->create(['care_type' => 'fertilizing']);
        CareReminder::factory()->for($plant)->dueIn(2)->create(['care_type' => 'other']);
        CareReminder::factory()->for($plant)->dueIn(0)->paused()->create(['care_type' => 'other']);

        $inactiveOwnerPlant = UserPlant::factory()->for(User::factory()->inactive())->create();
        CareReminder::factory()->for($inactiveOwnerPlant)->dueIn(0)->create();

        $this->artisan('care:send-reminders')
            ->expectsOutput('Care reminder notifications sent: 2')
            ->assertSuccessful();

        $this->artisan('care:send-reminders')
            ->expectsOutput('Care reminder notifications sent: 0')
            ->assertSuccessful();

        $this->assertSame(2, $customer->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'care_reminder',
            'related_type' => 'care_reminder',
            'related_id' => $today->id,
            'message' => 'حان اليوم موعد سقاية نبتتك «ريحان البلكون»',
        ]);
    }
}
