<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * اختبارات الأساس المشترك: شكل الرد، معالجة الأخطاء، الأدوار، الحساب المعطّل
 */
class FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // مسار مؤقت داخل الاختبار فقط، لتجربة حماية مدير النظام
        Route::middleware(['api', 'auth:sanctum', 'active', 'role:admin'])
            ->get('/api/v1/__test/admin-only', fn () => ApiResponse::success(['ok' => true]));
    }

    public function test_ping_returns_unified_success_response(): void
    {
        $this->getJson('/api/v1/ping')
            ->assertOk()
            ->assertJson(['success' => true, 'data' => ['version' => 'v1']])
            ->assertJsonStructure(['success', 'message', 'data']);
    }

    public function test_unknown_route_returns_json_404(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertJson(['success' => false]);
    }

    public function test_guest_cannot_access_protected_route(): void
    {
        $this->get('/api/v1/__test/admin-only')
            ->assertUnauthorized()
            ->assertJson(['success' => false]);
    }

    public function test_customer_cannot_access_admin_route(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/__test/admin-only')
            ->assertForbidden()
            ->assertJson(['success' => false]);
    }

    public function test_nursery_manager_cannot_access_admin_route(): void
    {
        Sanctum::actingAs(User::factory()->nurseryManager()->create());

        $this->getJson('/api/v1/__test/admin-only')->assertForbidden();
    }

    public function test_admin_can_access_admin_route(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/v1/__test/admin-only')
            ->assertOk()
            ->assertJson(['success' => true, 'data' => ['ok' => true]]);
    }

    public function test_inactive_account_is_rejected_even_with_valid_token(): void
    {
        Sanctum::actingAs(User::factory()->admin()->inactive()->create());

        $this->getJson('/api/v1/__test/admin-only')
            ->assertForbidden()
            ->assertJson(['success' => false]);
    }
}
