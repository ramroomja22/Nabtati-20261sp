<?php

namespace Tests\Feature\Admin;

use App\Models\Nursery;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Nurseries
 */
class ManageNurseriesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admin_can_manage_nurseries(): void
    {
        $nursery = Nursery::factory()->create();

        Sanctum::actingAs($nursery->manager);
        $this->getJson('/api/v1/admin/nurseries')->assertForbidden();
        $this->patchJson("/api/v1/admin/nurseries/{$nursery->id}/status", ['is_active' => false])->assertForbidden();
    }

    public function test_admin_can_list_nurseries_and_filter_by_status(): void
    {
        Nursery::factory()->count(2)->create();
        $pending = Nursery::factory()->inactive()->create(['name' => 'Pending Nursery']);
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/admin/nurseries')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'is_active', 'manager' => ['id', 'email'], 'products_count']]]);

        $this->getJson('/api/v1/admin/nurseries?status=inactive')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            ->assertJsonPath('data.0.is_active', false);

        $this->getJson('/api/v1/admin/nurseries?status=active')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_can_view_nursery_details_with_counts(): void
    {
        $nursery = Nursery::factory()->create();
        Product::factory()->count(3)->for($nursery)->create();
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/admin/nurseries/{$nursery->id}")
            ->assertOk()
            ->assertJsonPath('data.products_count', 3)
            ->assertJsonPath('data.orders_count', 0)
            ->assertJsonPath('data.manager.id', $nursery->manager_id);
    }

    public function test_admin_can_activate_pending_nursery_and_manager_can_then_login(): void
    {
        $nursery = Nursery::factory()->inactive()->create();
        $nursery->manager->update(['email' => 'pending@example.com']);
        Sanctum::actingAs($this->admin);

        $this->assertSame(0, Nursery::active()->count());

        $this->patchJson("/api/v1/admin/nurseries/{$nursery->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(1, Nursery::active()->count());

        $this->postJson('/api/v1/auth/login', ['email' => 'pending@example.com', 'password' => 'password'])
            ->assertOk();
    }

    public function test_admin_can_deactivate_nursery_and_manager_is_logged_out(): void
    {
        $nursery = Nursery::factory()->create();
        $nursery->manager->createToken('phone');
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/v1/admin/nurseries/{$nursery->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, Nursery::active()->count());
        $this->assertSame(0, $nursery->manager->tokens()->count());
    }

    public function test_unknown_nursery_returns_404(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/admin/nurseries/99999')->assertNotFound();
    }
}
