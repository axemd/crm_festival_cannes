<?php

namespace App\Application\Chatbot\DTO;

use App\Domain\Chatbot\Intent\IntentEnum;

final class IntentScore
{
    public function __construct(
        public readonly IntentEnum $intent,
        public readonly float $score,
        public readonly array $breakdown = [],
        public readonly array $matchedPatterns = [],
        public readonly array $matchedKeywords = [],
    ) {
    }

    public function meetsThreshold(float $threshold): bool
    {
        return $this->score >= $threshold;
    }

    public function toArray(): array
    {
        return [
            'intent' => $this->intent->value,
            'score' => round($this->score, 4),
            'breakdown' => $this->breakdown,
            'matched_patterns' => $this->matchedPatterns,
            'matched_keywords' => $this->matchedKeywords,
        ];
    }
}
