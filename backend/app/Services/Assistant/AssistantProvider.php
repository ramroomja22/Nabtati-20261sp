<?php

namespace App\Services\Assistant;

interface AssistantProvider
{
    public function answer(string $question, array $context, array $history): string;
}
