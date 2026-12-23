<?php

namespace Tests\Feature\Assistant;

use App\Models\KnowledgeBase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class KnowledgeBaseAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_knowledge_entries(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $id = $this->postJson('/api/v1/admin/knowledge-base', [
            'title' => 'سقاية الصبار',
            'content' => 'اسقِ الصبار فقط عندما تجف التربة تماماً.',
            'category' => 'watering',
        ])
            ->assertCreated()
            ->assertJsonPath('data.created_by', $admin->name)
            ->json('data.id');

        $this->putJson("/api/v1/admin/knowledge-base/{$id}", ['category' => 'general_care'])
            ->assertOk()
            ->assertJsonPath('data.category', 'general_care')
            ->assertJsonPath('data.title', 'سقاية الصبار');

        $this->getJson('/api/v1/admin/knowledge-base?category=general_care')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/knowledge-base?search=الصبار')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/admin/knowledge-base/{$id}")->assertOk();

        $this->deleteJson("/api/v1/admin/knowledge-base/{$id}")->assertOk();
        $this->assertDatabaseCount('knowledge_base', 0);
    }

    public function test_knowledge_entry_is_validated(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/v1/admin/knowledge-base', ['category' => 'cooking'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'content', 'category']);
    }

    public function test_only_admin_manages_knowledge_base(): void
    {
        $entry = KnowledgeBase::factory()->create();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/knowledge-base')->assertForbidden();
        $this->deleteJson("/api/v1/admin/knowledge-base/{$entry->id}")->assertForbidden();

        $this->assertModelExists($entry);
    }
}
