<?php

namespace App\Services\Assistant;

use App\Models\KnowledgeBase;
use App\Models\PlantType;

class KnowledgeBaseAssistant implements AssistantProvider
{
    public function answer(string $question, array $context, array $history): string
    {
        if ($context['plants']->isEmpty() && $context['knowledge']->isEmpty()) {
            return 'لم أجد معلومات كافية في مراجع نبتتي عن سؤالك. جرّب أن تذكر اسم النبتة أو المشكلة بوضوح، مثل: اصفرار الأوراق، أو سقاية البوتس، أو إضاءة الصبار.';
        }

        $lines = ['إليك ما وجدته في مراجع نبتتي:'];

        foreach ($context['plants'] as $plant) {
            $lines[] = $this->plantSummary($plant);
        }

        foreach ($context['knowledge'] as $entry) {
            $lines[] = $this->entrySummary($entry);
        }

        $lines[] = 'هذه إرشادات عامة. إذا استمرت المشكلة، يمكنك رفع صورة للنبتة للحصول على تقييم أولي لحالتها.';

        return implode("\n\n", $lines);
    }

    private function plantSummary(PlantType $plant): string
    {
        return implode("\n", array_filter([
            "• {$plant->common_name}:",
            $plant->watering_info ? "السقاية: {$plant->watering_info}" : null,
            $plant->light_info ? "الإضاءة: {$plant->light_info}" : null,
            $plant->fertilizing_info ? "التسميد: {$plant->fertilizing_info}" : null,
            $plant->temperature_info ? "الحرارة: {$plant->temperature_info}" : null,
        ]));
    }

    private function entrySummary(KnowledgeBase $entry): string
    {
        return "• {$entry->title}:\n{$entry->content}";
    }
}
