<?php

namespace App\Application\Chatbot\DTO;

final class ExtractedParameters
{
    public function __construct(
        public readonly ?\DateTimeInterface $date = null,
        public readonly ?\DateTimeInterface $time = null,
        public readonly ?\DateTimeInterface $timeStart = null,
        public readonly ?\DateTimeInterface $timeEnd = null,
        public readonly ?string $film = null,
        public readonly ?string $location = null,
        public readonly ?string $timeContext = null,
        public readonly array $rawValues = [],
    ) {
    }

    public function getMissingParameters(array $requiredParams): array
    {
        $missing = [];

        foreach ($requiredParams as $param) {
            $value = match ($param) {
                'date' => $this->date,
                'time' => $this->time,
                'time_start' => $this->timeStart,
                'time_end' => $this->timeEnd,
                'film' => $this->film,
                'location' => $this->location,
                'time_context' => $this->timeContext,
                default => null,
            };

            if (null === $value) {
                $missing[] = $param;
            }
        }

        return $missing;
    }

    public function has(string $param): bool
    {
        return match ($param) {
            'date' => null !== $this->date,
            'time' => null !== $this->time,
            'time_start' => null !== $this->timeStart,
            'time_end' => null !== $this->timeEnd,
            'film' => null !== $this->film,
            'location' => null !== $this->location,
            'time_context' => null !== $this->timeContext,
            default => false,
        };
    }

    public function with(string $param, mixed $value): self
    {
        return new self(
            date: 'date' === $param ? $value : $this->date,
            time: 'time' === $param ? $value : $this->time,
            timeStart: 'time_start' === $param ? $value : $this->timeStart,
            timeEnd: 'time_end' === $param ? $value : $this->timeEnd,
            film: 'film' === $param ? $value : $this->film,
            location: 'location' === $param ? $value : $this->location,
            timeContext: 'time_context' === $param ? $value : $this->timeContext,
            rawValues: $this->rawValues
        );
    }

    public function withRawValue(string $key, mixed $value): self
    {
        $newRawValues = $this->rawValues;
        $newRawValues[$key] = $value;

        return new self(
            date: $this->date,
            time: $this->time,
            timeStart: $this->timeStart,
            timeEnd: $this->timeEnd,
            film: $this->film,
            location: $this->location,
            timeContext: $this->timeContext,
            rawValues: $newRawValues
        );
    }

    public function hasTimeRange(): bool
    {
        return null !== $this->timeStart || null !== $this->timeEnd || null !== $this->timeContext;
    }

    public function getEffectiveDate(): \DateTimeInterface
    {
        return $this->date ?? new \DateTimeImmutable('today');
    }

    public function toArray(): array
    {
        return [
            'date' => $this->date?->format('Y-m-d'),
            'time' => $this->time?->format('H:i'),
            'time_start' => $this->timeStart?->format('H:i'),
            'time_end' => $this->timeEnd?->format('H:i'),
            'film' => $this->film,
            'location' => $this->location,
            'time_context' => $this->timeContext,
            'raw' => $this->rawValues,
        ];
    }
}
