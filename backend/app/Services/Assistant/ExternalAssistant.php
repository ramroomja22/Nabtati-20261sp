<?php

namespace App\Services\Assistant;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ExternalAssistant implements AssistantProvider
{
    public function __construct(
        private readonly string $url,
        private readonly int $timeout,
    ) {
    }

    public function answer(string $question, array $context, array $history): string
    {
        $answer = Http::timeout($this->timeout)
            ->post($this->url, [
                'question' => $question,
                'history' => $history,
                'context' => $this->context($context),
            ])
            ->throw()
            ->json('answer');

        if (! is_string($answer) || trim($answer) === '') {
            throw new RuntimeException('Empty answer from the assistant service.');
        }

        return trim($answer);
    }

    private function context(array $context): string
    {
        $plants = $context['plants']->map(fn ($plant) => "{$plant->common_name}: السقاية: {$plant->watering_info} الإضاءة: {$plant->light_info} التسميد: {$plant->fertilizing_info}");
        $knowledge = $context['knowledge']->map(fn ($entry) => "{$entry->title}: {$entry->content}");

        return $plants->toBase()->merge($knowledge)->implode("\n");
    }
}
