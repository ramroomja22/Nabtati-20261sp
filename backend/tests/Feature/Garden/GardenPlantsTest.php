<?php

namespace Tests\Feature\Garden;

use App\Models\CareReminder;
use App\Models\PlantType;
use App\Models\User;
use App\Models\UserPlant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GardenPlantsTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
        Sanctum::actingAs($this->customer);
    }

    public function test_customer_adds_a_plant_to_the_garden(): void
    {
        $type = PlantType::factory()->create();

        $this->postJson('/api/v1/garden/plants', [
            'nickname' => 'بوتس الصالون',
            'plant_type_id' => $type->id,
            'notes' => 'بجانب النافذة',
        ])
            ->assertCreated()
            ->assertJsonPath('data.nickname', 'بوتس الصالون')
            ->assertJsonPath('data.plant_type.id', $type->id)
            ->assertJsonPath('data.reminders', []);

        $this->assertDatabaseHas('user_plants', ['user_id' => $this->customer->id, 'nickname' => 'بوتس الصالون']);
    }

    public function test_plant_data_is_validated(): void
    {
        $this->postJson('/api/v1/garden/plants', ['plant_type_id' => 999])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nickname', 'plant_type_id']);
    }

    public function test_customer_lists_only_own_plants_with_next_care_date(): void
    {
        $plant = UserPlant::factory()->for($this->customer)->create();
        CareReminder::factory()->for($plant)->dueIn(4)->create();
        CareReminder::factory()->for($plant)->dueIn(1)->create(['care_type' => 'fertilizing']);
        CareReminder::factory()->for($plant)->dueIn(0)->paused()->create(['care_type' => 'other']);
        UserPlant::factory()->count(2)->create();

        $this->getJson('/api/v1/garden/plants')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $plant->id)
            ->assertJsonPath('data.0.active_reminders_count', 2)
            ->assertJsonPath('data.0.next_care_date', today()->addDay()->toDateString());
    }

    public function test_customer_updates_and_views_plant_details(): void
    {
        $plant = UserPlant::factory()->for($this->customer)->create();
        CareReminder::factory()->for($plant)->create();

        $this->putJson("/api/v1/garden/plants/{$plant->id}", ['nickname' => 'الاسم الجديد'])
            ->assertOk()
            ->assertJsonPath('data.nickname', 'الاسم الجديد');

        $this->getJson("/api/v1/garden/plants/{$plant->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.reminders')
            ->assertJsonPath('data.recent_logs', []);
    }

    public function test_deleting_a_plant_removes_its_reminders(): void
    {
        $plant = UserPlant::factory()->for($this->customer)->create();
        $reminder = CareReminder::factory()->for($plant)->create();

        $this->deleteJson("/api/v1/garden/plants/{$plant->id}")->assertOk();

        $this->assertModelMissing($plant);
        $this->assertModelMissing($reminder);
    }

    public function test_customer_cannot_access_another_customers_plant(): void
    {
        $plant = UserPlant::factory()->create();

        $this->getJson("/api/v1/garden/plants/{$plant->id}")->assertNotFound();
        $this->putJson("/api/v1/garden/plants/{$plant->id}", ['nickname' => 'x'])->assertNotFound();
        $this->deleteJson("/api/v1/garden/plants/{$plant->id}")->assertNotFound();
        $this->postJson("/api/v1/garden/plants/{$plant->id}/reminders", ['care_type' => 'watering', 'interval_days' => 3])->assertNotFound();

        $this->assertModelExists($plant);
    }

    public function test_garden_is_for_customers_only(): void
    {
        Sanctum::actingAs(User::factory()->nurseryManager()->create());

        $this->getJson('/api/v1/garden/plants')->assertForbidden();
    }
}
