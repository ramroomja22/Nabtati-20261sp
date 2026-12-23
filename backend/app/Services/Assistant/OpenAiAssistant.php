<?php

namespace App\Services\Assistant;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiAssistant implements AssistantProvider
{
    private const SYSTEM_PROMPT = 'أنت مساعد تطبيق نبتتي للعناية بالنباتات المنزلية. أجب بالعربية بإيجاز ووضوح، واعتمد على المعلومات المرفقة من مراجع التطبيق عندما تكون متاحة. إذا لم تكن متأكداً فقل ذلك، ولا تقدّم تشخيصاً نهائياً لأمراض النبات. أجب فقط عن الأسئلة المتعلقة بالنباتات والعناية بها.';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model,
        private readonly int $timeout,
    ) {
    }

    public function answer(string $question, array $context, array $history): string
    {
        $messages = [['role' => 'system', 'content' => self::SYSTEM_PROMPT]];

        $references = $this->references($context);
        if ($references !== '') {
            $messages[] = ['role' => 'system', 'content' => "معلومات من مراجع التطبيق:\n{$references}"];
        }

        foreach ($history as $message) {
            $messages[] = ['role' => $message['role'], 'content' => $message['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $question];

        $answer = Http::withToken($this->apiKey)
            ->timeout($this->timeout)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => 0.3,
            ])
            ->throw()
            ->json('choices.0.message.content');

        if (! is_string($answer) || trim($answer) === '') {
            throw new RuntimeException('Empty answer from OpenAI.');
        }

        return trim($answer);
    }

    private function references(array $context): string
    {
        $plants = $context['plants']->map(fn ($plant) => "{$plant->common_name}: السقاية {$plant->watering_info} الإضاءة {$plant->light_info} التسميد {$plant->fertilizing_info}");
        $knowledge = $context['knowledge']->map(fn ($entry) => "{$entry->title}: {$entry->content}");

        return $plants->merge($knowledge)->implode("\n");
    }
}
