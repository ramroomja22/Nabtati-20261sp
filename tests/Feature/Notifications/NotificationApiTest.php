<?php

namespace Tests\Feature\Notifications;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Module: Notifications - عرض الإشعارات وقراءتها
 */
class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_guest_cannot_view_notifications(): void
    {
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
    }

    public function test_user_sees_only_own_notifications_newest_first(): void
    {
        Notification::factory()->for($this->user)->create(['message' => 'old']);
        Notification::factory()->for($this->user)->create(['message' => 'new']);
        Notification::factory()->count(3)->create(); // لمستخدمين آخرين
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.message', 'new')
            ->assertJsonStructure(['data' => [['id', 'type', 'message', 'related', 'is_read', 'created_at']], 'meta']);
    }

    public function test_user_can_filter_unread_and_get_unread_count(): void
    {
        Notification::factory()->count(2)->for($this->user)->create();
        Notification::factory()->read()->for($this->user)->create();
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/notifications?unread=1')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/notifications/unread-count')->assertOk()->assertJsonPath('data.unread_count', 2);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $notification = Notification::factory()->for($this->user)->create();
        Sanctum::actingAs($this->user);

        $this->patchJson("/api/v1/notifications/{$notification->id}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_user_cannot_mark_another_users_notification(): void
    {
        $foreign = Notification::factory()->create();
        Sanctum::actingAs($this->user);

        $this->patchJson("/api/v1/notifications/{$foreign->id}/read")->assertNotFound();

        $this->assertFalse($foreign->fresh()->is_read);
    }

    public function test_mark_all_as_read_affects_only_own_notifications(): void
    {
        Notification::factory()->count(3)->for($this->user)->create();
        $foreign = Notification::factory()->create();
        Sanctum::actingAs($this->user);

        $this->patchJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_count', 3);

        $this->assertSame(0, $this->user->notifications()->where('is_read', false)->count());
        $this->assertFalse($foreign->fresh()->is_read);
    }
}
