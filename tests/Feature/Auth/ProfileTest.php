<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Use Case: Manage Profile
 */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_guest_cannot_view_profile(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_user_can_view_own_profile(): void
    {
        $user = User::factory()->create(['name' => 'Sara']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Sara')
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonMissingPath('data.password_hash');
    }

    public function test_user_can_update_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/auth/me', [
            'name' => 'New Name',
            'phone' => '0999111222',
            'default_latitude' => 33.5138,
            'default_longitude' => 36.2765,
            'default_delivery_address' => 'Damascus',
        ])->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.default_location.latitude', 33.5138)
            ->assertJsonPath('data.default_location.address', 'Damascus');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name', 'phone' => '0999111222']);
    }

    public function test_profile_update_cannot_change_role_or_activation(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/auth/me', ['role_id' => 999, 'is_active' => false, 'name' => 'X'])->assertOk();

        $user->refresh();
        $this->assertTrue($user->isCustomer());
        $this->assertTrue($user->is_active);
    }

    public function test_profile_update_rejects_email_used_by_another_user(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/auth/me', ['email' => 'taken@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_change_password_requires_correct_current_password(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/v1/auth/me/password', [
            'current_password' => 'wrong-pass',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password']);
    }

    public function test_user_can_change_password_and_login_with_new_one(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/auth/me/password', [
            'current_password' => 'password',
            'password' => 'newSecret123',
            'password_confirmation' => 'newSecret123',
        ])->assertOk();

        $this->assertTrue(Hash::check('newSecret123', $user->fresh()->password_hash));

        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'newSecret123'])
            ->assertOk();
    }
}
