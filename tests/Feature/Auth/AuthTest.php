<?php

namespace Tests\Feature\Auth;

use App\Models\Nursery;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Use Cases: Register Account, Log In
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function customerPayload(array $overrides = []): array
    {
        return array_merge([
            'account_type' => 'customer',
            'name' => 'Sara',
            'email' => 'sara@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '0933123456',
        ], $overrides);
    }

    private function managerPayload(array $overrides = []): array
    {
        return array_merge([
            'account_type' => 'nursery_manager',
            'name' => 'Ahmad',
            'email' => 'ahmad@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '0944123456',
            'nursery' => [
                'name' => 'Green Nursery',
                'address' => 'Damascus - Mezzeh',
                'latitude' => 33.503,
                'longitude' => 36.255,
                'phone' => '0944123456',
                'wallet_name' => 'Syriatel Cash',
                'wallet_account' => '0944123456',
            ],
        ], $overrides);
    }

    // ---------------- Register ----------------

    public function test_customer_can_register_and_receives_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->customerPayload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'sara@example.com')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonPath('data.user.is_active', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password_hash');

        $this->assertNotEmpty($response->json('data.token'));

        $user = User::where('email', 'sara@example.com')->first();
        $this->assertTrue(Hash::check('secret123', $user->password_hash), 'Password must be stored hashed');
        $this->assertNotSame('secret123', $user->password_hash);
    }

    public function test_nursery_manager_registers_as_inactive_with_nursery_and_no_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->managerPayload());

        $response->assertCreated()
            ->assertJsonPath('data.user.role', 'nursery_manager')
            ->assertJsonPath('data.user.is_active', false)
            ->assertJsonPath('data.user.nursery.name', 'Green Nursery')
            ->assertJsonPath('data.token', null);

        $manager = User::where('email', 'ahmad@example.com')->first();
        $this->assertDatabaseHas('nurseries', ['manager_id' => $manager->id, 'name' => 'Green Nursery']);
        $this->assertSame(0, Nursery::active()->count(), 'A pending nursery must not be visible');
    }

    public function test_manager_registration_requires_nursery_data(): void
    {
        $this->postJson('/api/v1/auth/register', $this->managerPayload(['nursery' => null]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nursery']);

        $this->postJson('/api/v1/auth/register', $this->managerPayload(['nursery' => ['name' => 'Only name']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nursery.address', 'nursery.latitude', 'nursery.longitude', 'nursery.wallet_account']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_invalid_data(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['account_type', 'name', 'email', 'password']);

        // كلمة مرور ضعيفة + تأكيد غير مطابق + نوع حساب غير مسموح
        $this->postJson('/api/v1/auth/register', $this->customerPayload([
            'account_type' => 'admin',
            'password' => '123',
            'password_confirmation' => '456',
        ]))->assertStatus(422)->assertJsonValidationErrors(['account_type', 'password']);
    }

    public function test_registration_rejects_duplicate_email_case_insensitive(): void
    {
        $this->postJson('/api/v1/auth/register', $this->customerPayload())->assertCreated();

        $this->postJson('/api/v1/auth/register', $this->customerPayload(['email' => 'SARA@example.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    // ---------------- Login / Logout ----------------

    public function test_user_can_login_and_access_profile_with_token(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'user@example.com')
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'user@example.com');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong-pass'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_login_fails_for_unknown_email(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'password'])
            ->assertUnauthorized();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.com']);

        $this->postJson('/api/v1/auth/login', ['email' => 'off@example.com', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_pending_nursery_manager_cannot_login_until_approved(): void
    {
        $this->postJson('/api/v1/auth/register', $this->managerPayload())->assertCreated();

        $this->postJson('/api/v1/auth/login', ['email' => 'ahmad@example.com', 'password' => 'secret123'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is pending administrator approval.');
    }

    public function test_logout_deletes_current_token(): void
    {
        User::factory()->create(['email' => 'user@example.com']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'password'])
            ->json('data.token');

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong-pass'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong-pass'])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }
}
