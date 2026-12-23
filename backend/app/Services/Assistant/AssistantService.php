<?php

namespace App\Services\Assistant;

use App\Enums\MessageSender;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Throwable;

class AssistantService
{
    public function __construct(
        private readonly AssistantProvider $provider,
        private readonly KnowledgeSearch $search,
    ) {
    }

    public function ask(User $user, ?Conversation $conversation, string $question): Conversation
    {
        $history = $conversation ? $this->history($conversation) : [];

        try {
            $answer = $this->provider->answer($question, $this->search->find($question), $history);
        } catch (Throwable $e) {
            Log::error('Assistant failed to answer', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            throw new ServiceUnavailableHttpException(null, 'The assistant is temporarily unavailable. Please try again later.');
        }

        return DB::transaction(function () use ($user, $conversation, $question, $answer) {
            $conversation ??= $user->conversations()->create();

            $conversation->messages()->create(['sender' => MessageSender::User, 'content' => $question, 'sent_at' => now()]);
            $conversation->messages()->create(['sender' => MessageSender::Assistant, 'content' => $answer, 'sent_at' => now()]);
            $conversation->touch();

            return $conversation->load(['messages' => fn ($q) => $q->orderBy('id')]);
        });
    }

    public function list(User $user): LengthAwarePaginator
    {
        return $user->conversations()
            ->with(['firstMessage', 'latestMessage'])
            ->withCount('messages')
            ->latest('updated_at')
            ->paginate(20);
    }

    public function details(Conversation $conversation): Conversation
    {
        return $conversation->load(['messages' => fn ($q) => $q->orderBy('id')]);
    }

    private function history(Conversation $conversation): array
    {
        return $conversation->messages()
            ->latest('id')
            ->limit(6)
            ->get()
            ->reverse()
            ->map(fn (Message $message) => [
                'role' => $message->sender === MessageSender::User ? 'user' : 'assistant',
                'content' => $message->content,
            ])
            ->values()
            ->all();
    }
}
