<?php

namespace Tests\Feature\Garden;

use App\Enums\CareStatus;
use App\Models\CareReminder;
use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CareRemindersTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private UserPlant $plant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
        $this->plant = UserPlant::factory()->for($this->customer)->create();
        Sanctum::actingAs($this->customer);
    }

    public function test_creating_reminder_sets_next_date_from_interval(): void
    {
        $this->postJson("/api/v1/garden/plants/{$this->plant->id}/reminders", [
            'care_type' => 'watering',
            'interval_days' => 3,
        ])
            ->assertCreated()
            ->assertJsonPath('data.care_type', 'watering')
            ->assertJsonPath('data.next_date', today()->addDays(3)->toDateString())
            ->assertJsonPath('data.days_left', 3)
            ->assertJsonPath('data.is_due', false)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_customer_can_choose_the_first_date(): void
    {
        $this->postJson("/api/v1/garden/plants/{$this->plant->id}/reminders", [
            'care_type' => 'fertilizing',
            'interval_days' => 30,
            'next_date' => today()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.next_date', today()->toDateString())
            ->assertJsonPath('data.is_due', true);
    }

    public function test_reminder_data_is_validated(): void
    {
        CareReminder::factory()->for($this->plant)->create(['care_type' => 'watering']);

        $this->postJson("/api/v1/garden/plants/{$this->plant->id}/reminders", [
            'care_type' => 'watering',
            'interval_days' => 0,
            'next_date' => today()->subDay()->toDateString(),
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['care_type', 'interval_days', 'next_date']);

        $this->postJson("/api/v1/garden/plants/{$this->plant->id}/reminders", [
            'care_type' => 'other',
            'interval_days' => 10,
        ])->assertCreated();
    }

    public function test_marking_reminder_as_done_logs_care_and_schedules_next_date(): void
    {
        $reminder = CareReminder::factory()->for($this->plant)->dueIn(0)->create(['interval_days' => 4]);

        $this->postJson("/api/v1/garden/reminders/{$reminder->id}/done", ['notes' => 'سقاية خفيفة'])
            ->assertOk()
            ->assertJsonPath('data.next_date', today()->addDays(4)->toDateString())
            ->assertJsonPath('data.is_due', false);

        $this->assertDatabaseHas('care_logs', [
            'user_plant_id' => $this->plant->id,
            'care_reminder_id' => $reminder->id,
            'care_type' => 'watering',
            'notes' => 'سقاية خفيفة',
        ]);

        $this->getJson("/api/v1/garden/plants/{$this->plant->id}/logs")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.care_type_label', 'سقاية');
    }

    public function test_paused_reminder_cannot_be_marked_done_and_resume_moves_old_date_to_today(): void
    {
        $reminder = CareReminder::factory()->for($this->plant)->dueIn(-5)->create();

        $this->patchJson("/api/v1/garden/reminders/{$reminder->id}/status", ['status' => 'paused'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paused')
            ->assertJsonPath('data.is_due', false);

        $this->postJson("/api/v1/garden/reminders/{$reminder->id}/done")->assertStatus(409);

        $this->patchJson("/api/v1/garden/reminders/{$reminder->id}/status", ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.next_date', today()->toDateString());

        $this->assertDatabaseCount('care_logs', 0);
    }

    public function test_customer_updates_and_deletes_reminder(): void
    {
        $reminder = CareReminder::factory()->for($this->plant)->create();

        $this->putJson("/api/v1/garden/reminders/{$reminder->id}", ['interval_days' => 10])
            ->assertOk()
            ->assertJsonPath('data.interval_days', 10);

        $this->deleteJson("/api/v1/garden/reminders/{$reminder->id}")->assertOk();
        $this->assertModelMissing($reminder);
    }

    public function test_upcoming_lists_active_reminders_due_soon_including_overdue(): void
    {
        $overdue = CareReminder::factory()->for($this->plant)->dueIn(-2)->create();
        $soon = CareReminder::factory()->for($this->plant)->dueIn(5)->create(['care_type' => 'fertilizing']);
        CareReminder::factory()->for($this->plant)->dueIn(20)->create(['care_type' => 'other']);
        CareReminder::factory()->for($this->plant)->dueIn(1)->paused()->create(['care_type' => 'other']);
        CareReminder::factory()->dueIn(0)->create();

        $this->getJson('/api/v1/garden/reminders/upcoming')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $overdue->id)
            ->assertJsonPath('data.0.days_left', -2)
            ->assertJsonPath('data.0.plant.nickname', $this->plant->nickname)
            ->assertJsonPath('data.1.id', $soon->id);

        $this->getJson('/api/v1/garden/reminders/upcoming?days=30')->assertOk()->assertJsonCount(3, 'data');
    }


    public function test_customer_cannot_touch_another_customers_reminder(): void
    {
        $reminder = CareReminder::factory()->create();

        $this->putJson("/api/v1/garden/reminders/{$reminder->id}", ['interval_days' => 9])->assertNotFound();
        $this->postJson("/api/v1/garden/reminders/{$reminder->id}/done")->assertNotFound();
        $this->patchJson("/api/v1/garden/reminders/{$reminder->id}/status", ['status' => 'paused'])->assertNotFound();
        $this->deleteJson("/api/v1/garden/reminders/{$reminder->id}")->assertNotFound();

        $this->assertSame(CareStatus::Active, $reminder->fresh()->status);
    }
}
