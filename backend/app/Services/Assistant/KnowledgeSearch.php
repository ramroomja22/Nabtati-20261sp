<?php

namespace App\Services\Assistant;

use App\Models\KnowledgeBase;
use App\Models\PlantType;

class KnowledgeSearch
{
    private const STOP_WORDS = [
        'كيف', 'ماذا', 'متي', 'لماذا', 'هل', 'علي', 'الي', 'من', 'في', 'عن', 'مع', 'هذا', 'هذه',
        'اريد', 'عندي', 'شو', 'ليش', 'قديش', 'كم', 'نبتتي', 'نبتتك', 'نبته', 'نبات', 'النبات', 'يجب', 'لازم',
    ];

    public function find(string $question): array
    {
        $text = $this->normalize($question);
        $keywords = $this->keywords($text);

        $knowledge = KnowledgeBase::all()
            ->map(function (KnowledgeBase $entry) use ($keywords) {
                $title = $this->normalize($entry->title);
                $content = $this->normalize($entry->content);

                $entry->score = collect($keywords)->sum(fn (string $word) => (str_contains($title, $word) ? 2 : 0) + (str_contains($content, $word) ? 1 : 0));

                return $entry;
            })
            ->filter(fn (KnowledgeBase $entry) => $entry->score > 0)
            ->sortByDesc('score')
            ->take(3)
            ->values();

        $plants = PlantType::all()
            ->filter(function (PlantType $plant) use ($text) {
                $name = $this->stripArticle($this->normalize(preg_replace('/\(.*$/u', '', $plant->common_name)));

                return $name !== '' && str_contains($text, $name);
            })
            ->take(2)
            ->values();

        return ['knowledge' => $knowledge, 'plants' => $plants];
    }

    public function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = str_replace(['أ', 'إ', 'آ', 'ة', 'ى', 'ـ'], ['ا', 'ا', 'ا', 'ه', 'ي', ''], $text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private function keywords(string $text): array
    {
        return collect(explode(' ', $text))
            ->map(fn (string $word) => $this->stripArticle($word))
            ->filter(fn (string $word) => mb_strlen($word) >= 3 && ! in_array($word, self::STOP_WORDS, true))
            ->unique()
            ->values()
            ->all();
    }

    private function stripArticle(string $word): string
    {
        return mb_strlen($word) > 4 && str_starts_with($word, 'ال') ? mb_substr($word, 2) : $word;
    }
}
