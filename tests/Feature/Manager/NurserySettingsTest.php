<?php

namespace Tests\Feature\Manager;

use App\Models\Nursery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Nursery Service Settings
 */
class NurserySettingsTest extends TestCase
{
    use RefreshDatabase;

    private Nursery $nursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->nursery = Nursery::factory()->create(['name' => 'My Nursery']);
        Sanctum::actingAs($this->nursery->manager);
    }

    public function test_customer_cannot_access_manager_routes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/manager/nursery')->assertForbidden();
    }

    public function test_manager_can_view_own_nursery(): void
    {
        $this->getJson('/api/v1/manager/nursery')
            ->assertOk()
            ->assertJsonPath('data.id', $this->nursery->id)
            ->assertJsonPath('data.name', 'My Nursery')
            ->assertJsonStructure(['data' => ['services' => ['delivery_available', 'delivery_base_fee'], 'wallet', 'products_count']]);
    }

    public function test_manager_can_update_basic_information(): void
    {
        $this->putJson('/api/v1/manager/nursery', [
            'name' => 'New Name',
            'latitude' => 33.51,
            'longitude' => 36.29,
        ])->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.location.latitude', 33.51);

        $this->putJson('/api/v1/manager/nursery', ['latitude' => 200])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);
    }

    public function test_manager_can_update_service_settings(): void
    {
        $this->putJson('/api/v1/manager/nursery/settings', [
            'store_status' => 'busy',
            'delivery_service_available' => true,
            'delivery_base_fee' => 3000,
            'delivery_fee_per_km' => 750,
            'arrangement_service_available' => true,
            'arrangement_fee' => 12000,
            'wallet_name' => 'MTN Cash',
        ])->assertOk()
            ->assertJsonPath('data.store_status', 'busy')
            ->assertJsonPath('data.services.delivery_fee_per_km', 750)
            ->assertJsonPath('data.services.arrangement_available', true)
            ->assertJsonPath('data.wallet.name', 'MTN Cash');
    }

    public function test_settings_are_validated(): void
    {
        $this->putJson('/api/v1/manager/nursery/settings', [
            'store_status' => 'sleeping',
            'delivery_base_fee' => -5,
            'arrangement_service_available' => 'yes please',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['store_status', 'delivery_base_fee', 'arrangement_service_available']);
    }

    public function test_manager_cannot_change_nursery_owner_or_id(): void
    {
        $other = User::factory()->nurseryManager()->create();

        $this->putJson('/api/v1/manager/nursery', ['manager_id' => $other->id, 'id' => 999, 'name' => 'X'])->assertOk();

        $this->assertDatabaseHas('nurseries', ['id' => $this->nursery->id, 'manager_id' => $this->nursery->manager_id]);
    }
}
