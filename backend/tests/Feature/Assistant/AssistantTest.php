<?php

namespace Tests\Feature\Assistant;

use App\Enums\KnowledgeCategory;
use App\Models\Conversation;
use App\Models\KnowledgeBase;
use App\Models\PlantType;
use App\Models\User;
use App\Services\Assistant\AssistantProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['nabtati.assistant.driver' => 'knowledge_base']);
        $this->customer = User::factory()->create();
        Sanctum::actingAs($this->customer);
    }

    public function test_assistant_answers_from_knowledge_base_and_encyclopedia(): void
    {
        KnowledgeBase::factory()->create([
            'title' => 'اصفرار الأوراق',
            'content' => 'افحص رطوبة التربة أولاً.',
            'category' => KnowledgeCategory::Diseases,
        ]);
        PlantType::factory()->create(['common_name' => 'البوتس', 'watering_info' => 'مرة أسبوعياً.']);

        $response = $this->postJson('/api/v1/assistant/ask', ['question' => 'لماذا أوراق البوتس فيها اصفرار؟'])
            ->assertOk()
            ->assertJsonCount(2, 'data.messages')
            ->assertJsonPath('data.messages.0.sender', 'user')
            ->assertJsonPath('data.messages.1.sender', 'assistant');

        $answer = $response->json('data.messages.1.content');
        $this->assertStringContainsString('افحص رطوبة التربة أولاً', $answer);
        $this->assertStringContainsString('مرة أسبوعياً', $answer);
    }

    public function test_follow_up_question_continues_the_same_conversation(): void
    {
        $id = $this->postJson('/api/v1/assistant/ask', ['question' => 'سؤال أول'])->assertOk()->json('data.id');

        $this->postJson('/api/v1/assistant/ask', ['question' => 'سؤال ثاني', 'conversation_id' => $id])
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonCount(4, 'data.messages');

        $this->assertSame(1, Conversation::count());
    }

    public function test_unknown_question_gets_a_clear_fallback_answer(): void
    {
        $answer = $this->postJson('/api/v1/assistant/ask', ['question' => 'ما عاصمة فرنسا'])
            ->assertOk()
            ->json('data.messages.1.content');

        $this->assertStringContainsString('لم أجد معلومات كافية', $answer);
    }

    public function test_external_service_answers_with_question_history_and_context(): void
    {
        config(['nabtati.assistant.driver' => 'external', 'nabtati.assistant.url' => 'http://nabtati-ai.test/chat']);
        Http::fake(['nabtati-ai.test/*' => Http::response(['answer' => 'اسقِ البوتس مرة أسبوعياً.'])]);
        PlantType::factory()->create(['common_name' => 'البوتس', 'watering_info' => 'مرة أسبوعياً.']);

        $id = $this->postJson('/api/v1/assistant/ask', ['question' => 'كيف أسقي البوتس؟'])
            ->assertOk()
            ->assertJsonPath('data.messages.1.content', 'اسقِ البوتس مرة أسبوعياً.')
            ->json('data.id');

        Http::assertSent(fn ($request) => $request->url() === 'http://nabtati-ai.test/chat'
            && $request['question'] === 'كيف أسقي البوتس؟'
            && $request['history'] === []
            && str_contains($request['context'], 'مرة أسبوعياً'));

        $this->postJson('/api/v1/assistant/ask', ['question' => 'وفي الشتاء؟', 'conversation_id' => $id])->assertOk();

        Http::assertSent(fn ($request) => $request['question'] === 'وفي الشتاء؟'
            && count($request['history']) === 2
            && $request['history'][0] === ['role' => 'user', 'content' => 'كيف أسقي البوتس؟']);
    }

    public function test_external_service_receives_knowledge_when_no_plant_matches(): void
    {
        config(['nabtati.assistant.driver' => 'external', 'nabtati.assistant.url' => 'http://nabtati-ai.test/chat']);
        Http::fake(['nabtati-ai.test/*' => Http::response(['answer' => 'افحص رطوبة التربة.'])]);
        KnowledgeBase::factory()->create(['title' => 'اصفرار الأوراق', 'content' => 'افحص رطوبة التربة أولاً.']);

        $this->postJson('/api/v1/assistant/ask', ['question' => 'لماذا يحدث اصفرار الأوراق؟'])->assertOk();

        Http::assertSent(fn ($request) => str_contains($request['context'], 'افحص رطوبة التربة أولاً'));
    }

    public function test_provider_failure_returns_503_and_saves_nothing(): void
    {
        $this->app->bind(AssistantProvider::class, fn () => new class implements AssistantProvider
        {
            public function answer(string $question, array $context, array $history): string
            {
                throw new RuntimeException('down');
            }
        });

        $this->postJson('/api/v1/assistant/ask', ['question' => 'كيف أسقي البوتس؟'])
            ->assertStatus(503)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('conversations', 0);
    }

    public function test_conversations_are_listed_shown_and_deleted_by_owner_only(): void
    {
        $id = $this->postJson('/api/v1/assistant/ask', ['question' => 'كيف أسمّد الورد؟'])->json('data.id');
        $foreign = Conversation::create(['user_id' => User::factory()->create()->id]);

        $this->getJson('/api/v1/assistant/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'كيف أسمّد الورد؟')
            ->assertJsonPath('data.0.messages_count', 2);

        $this->getJson("/api/v1/assistant/conversations/{$id}")->assertOk()->assertJsonCount(2, 'data.messages');
        $this->getJson("/api/v1/assistant/conversations/{$foreign->id}")->assertNotFound();
        $this->postJson('/api/v1/assistant/ask', ['question' => 'سؤال', 'conversation_id' => $foreign->id])->assertNotFound();
        $this->deleteJson("/api/v1/assistant/conversations/{$foreign->id}")->assertNotFound();

        $this->deleteJson("/api/v1/assistant/conversations/{$id}")->assertOk();
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_question_is_validated_and_assistant_is_for_customers(): void
    {
        $this->postJson('/api/v1/assistant/ask', ['question' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['question']);

        Sanctum::actingAs(User::factory()->nurseryManager()->create());
        $this->postJson('/api/v1/assistant/ask', ['question' => 'سؤال'])->assertForbidden();
    }
}
