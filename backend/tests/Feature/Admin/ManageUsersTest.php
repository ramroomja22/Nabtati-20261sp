<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Users
 */
class ManageUsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admin_can_list_users(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/users')->assertForbidden();

        Sanctum::actingAs(User::factory()->nurseryManager()->create());
        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_admin_can_list_users_with_pagination(): void
    {
        User::factory()->count(3)->create();
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/admin/users?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.per_page', 2)
            ->assertJsonPath('meta.pagination.total', 4) // 3 + admin
            ->assertJsonMissingPath('data.0.password_hash');
    }

    public function test_admin_can_filter_users_by_role_search_and_status(): void
    {
        User::factory()->count(2)->create();
        User::factory()->nurseryManager()->create(['email' => 'manager@example.com']);
        User::factory()->inactive()->create(['email' => 'off@example.com']);
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/admin/users?role=nursery_manager')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'manager@example.com');

        $this->getJson('/api/v1/admin/users?search=off@')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'off@example.com');

        $this->getJson('/api/v1/admin/users?is_active=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_active', false);
    }

    public function test_list_rejects_invalid_filters(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/v1/admin/users?role=superuser&per_page=500')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role', 'per_page']);
    }

    public function test_admin_can_view_a_user(): void
    {
        $user = User::factory()->create(['name' => 'Sara']);
        Sanctum::actingAs($this->admin);

        $this->getJson("/api/v1/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Sara');

        $this->getJson('/api/v1/admin/users/99999')->assertNotFound();
    }

    public function test_admin_can_deactivate_user_and_their_tokens_are_revoked(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $user->createToken('phone');
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/v1/admin/users/{$user->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($user->fresh()->is_active);
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'password'])
            ->assertForbidden();
    }

    public function test_admin_can_reactivate_user(): void
    {
        $user = User::factory()->inactive()->create();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/v1/admin/users/{$user->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    public function test_admin_cannot_change_own_status(): void
    {
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/v1/admin/users/{$this->admin->id}/status", ['is_active' => false])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['is_active']);

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_status_change_requires_boolean(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/v1/admin/users/{$user->id}/status", ['is_active' => 'maybe'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['is_active']);
    }
}
