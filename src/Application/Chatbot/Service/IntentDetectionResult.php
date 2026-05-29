<?php

namespace App\Application\Chatbot\Service;

use App\Application\Chatbot\DTO\IntentScore;
use App\Domain\Chatbot\Intent\IntentEnum;

final class IntentDetectionResult
{
    public function __construct(
        public readonly ?IntentEnum $intent,
        public readonly float $confidence,
        public readonly bool $isAmbiguous,
        public readonly string $reason,
        public readonly ?IntentScore $selectedScore = null,
        public readonly array $candidates = [],
        public readonly array $allScores = [],
    ) {
    }

    public function isSuccessful(): bool
    {
        return null !== $this->intent
            && IntentEnum::UNKNOWN !== $this->intent
            && !$this->isAmbiguous;
    }

    public function isConfident(): bool
    {
        return $this->isSuccessful();
    }

    public function isUnknown(): bool
    {
        return IntentEnum::UNKNOWN === $this->intent || null === $this->intent;
    }

    public function toArray(): array
    {
        return [
            'intent' => $this->intent?->value,
            'confidence' => round($this->confidence, 4),
            'is_ambiguous' => $this->isAmbiguous,
            'reason' => $this->reason,
            'selected_score' => $this->selectedScore?->toArray(),
            'candidates' => array_map(fn($c) => $c->toArray(), $this->candidates),
        ];
    }
}
