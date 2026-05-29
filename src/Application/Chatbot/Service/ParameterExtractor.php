<?php

namespace App\Application\Chatbot\Service;

use App\Application\Chatbot\DTO\ExtractedParameters;

class ParameterExtractor
{
    public function __construct(
        private readonly ?EntityExtractionClient $entityExtractionClient = null,
        private readonly ?GazetteerSyncService $gazetteerSyncService = null,
    ) {
    }

    private const DATE_PATTERNS = [
        '/\baujourd\'?hui\b/iu' => 'today',
        '/\bdemain\b/iu' => 'tomorrow',
        '/\baprès[- ]?demain\b/iu' => 'day_after_tomorrow',
        '/\b(\d{1,2})[\/\-](\d{1,2})(?:[\/\-](\d{2,4}))?\b/' => 'numeric',
        '/\b(?:\w+\s+)?(\d{1,2})\s*(janvier|février|fevrier|mars|avril|mai|juin|juillet|août|aout|septembre|octobre|novembre|décembre|decembre)(?:\s+(\d{2,4}))?\b/iu' => 'textual',
        '/\b(lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche)\b/iu' => 'weekday',
    ];

    private const TIME_PATTERNS = [
        '/\b(\d{1,2})[h:](\d{2})?\b/i',
        '/\b(\d{1,2})\s*heures?\b/i',
        '/\bmidi\b/i',
        '/\bminuit\b/i',
    ];

    private const MONTHS_FR = [
        'janvier' => 1,
        'février' => 2,
        'fevrier' => 2,
        'mars' => 3,
        'avril' => 4,
        'mai' => 5,
        'juin' => 6,
        'juillet' => 7,
        'août' => 8,
        'aout' => 8,
        'septembre' => 9,
        'octobre' => 10,
        'novembre' => 11,
        'décembre' => 12,
        'decembre' => 12,
    ];

    private const WEEKDAYS_FR = [
        'lundi' => 1,
        'mardi' => 2,
        'mercredi' => 3,
        'jeudi' => 4,
        'vendredi' => 5,
        'samedi' => 6,
        'dimanche' => 7,
    ];

    public function extract(string $text, array $history = []): ExtractedParameters
    {
        $rawValues = [];

        if (null !== $this->gazetteerSyncService) {
            try {
                $rawValues['gazetteer_sync_triggered'] = $this->gazetteerSyncService->syncIfNeeded();
            } catch (\Throwable) {
                $rawValues['gazetteer_sync_triggered'] = false;
            }
        }

        $contextParams = $this->extractFromContext($text, $history, $rawValues);

        $film = $contextParams['film'] ?? null;

        $nerStructured = $this->extractWithNer($text, $rawValues);

        $date = $this->extractDateFromNer($nerStructured, $rawValues) ?? $this->extractDate($text, $rawValues);
        $time = $this->extractTimeFromNer($nerStructured, $rawValues) ?? $this->extractTime($text, $rawValues);
        $timeRange = $this->extractTimeRangeFromNer($nerStructured, $rawValues);
        if (null === $timeRange['start'] && null === $timeRange['end']) {
            $timeRange = $this->extractTimeRange($text, $rawValues);
        }
        $timeContext = $this->extractTimeContextFromNer($nerStructured, $rawValues) ?? $this->extractTimeContext($text, $rawValues);

        if (isset($contextParams['location'])) {
            $location = $contextParams['location'];
        } else {
            $location = $this->extractLocationFromNer($nerStructured, $rawValues) ?? $this->extractLocation($text, $rawValues);
        }

        $film = $film
            ?? $this->extractFilmFromNer($nerStructured, $rawValues)
            ?? $this->extractFilm($text, $rawValues);

        return new ExtractedParameters(
            date: $date,
            time: $time,
            timeStart: $timeRange['start'] ?? null,
            timeEnd: $timeRange['end'] ?? null,
            film: $film,
            location: $location,
            timeContext: $timeContext,
            rawValues: $rawValues
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractWithNer(string $text, array &$rawValues): ?array
    {
        if (null === $this->entityExtractionClient) {
            return null;
        }

        try {
            $payload = $this->entityExtractionClient->extract($text);
            $structured = $payload['structured'] ?? null;

            if (!\is_array($structured)) {
                return null;
            }

            $rawValues['ner_used'] = true;
            $rawValues['ner_structured'] = $structured;
            $rawValues['ner_entities'] = $payload['entities'] ?? [];

            return $structured;
        } catch (\Throwable) {
            $rawValues['ner_used'] = false;

            return null;
        }
    }

    private function extractDateFromNer(?array $nerStructured, array &$rawValues): ?\DateTimeInterface
    {
        if (null === $nerStructured || empty($nerStructured['date'])) {
            return null;
        }

        $dateExpression = trim((string) $nerStructured['date']);
        if ('' === $dateExpression) {
            return null;
        }

        $rawValues['date_raw'] = $dateExpression;
        $parsed = $this->extractDate($dateExpression, $rawValues);

        return $parsed;
    }

    private function extractTimeFromNer(?array $nerStructured, array &$rawValues): ?\DateTimeInterface
    {
        if (null === $nerStructured || empty($nerStructured['time'])) {
            return null;
        }

        $value = trim((string) $nerStructured['time']);
        if ('' === $value) {
            return null;
        }

        $rawValues['time_raw'] = $value;

        if (preg_match('/^(\d{2}):(\d{2})$/', $value, $matches)) {
            $hour = (int) $matches[1];
            $minute = (int) $matches[2];
            if ($this->isValidHour($hour, $minute)) {
                return new \DateTimeImmutable(sprintf('%02d:%02d', $hour, $minute));
            }
        }

        return $this->extractTime($value, $rawValues);
    }

    private function extractTimeRangeFromNer(?array $nerStructured, array &$rawValues): array
    {
        $result = ['start' => null, 'end' => null];

        if (null === $nerStructured) {
            return $result;
        }

        $start = $nerStructured['time_start'] ?? null;
        $end = $nerStructured['time_end'] ?? null;

        if (\is_string($start) && preg_match('/^(\d{2}):(\d{2})$/', $start, $matches)) {
            $hour = (int) $matches[1];
            $minute = (int) $matches[2];
            if ($this->isValidHour($hour, $minute)) {
                $result['start'] = new \DateTimeImmutable(sprintf('%02d:%02d', $hour, $minute));
            }
        }

        if (\is_string($end) && preg_match('/^(\d{2}):(\d{2})$/', $end, $matches)) {
            $hour = (int) $matches[1];
            $minute = (int) $matches[2];
            if ($this->isValidHour($hour, $minute)) {
                $result['end'] = new \DateTimeImmutable(sprintf('%02d:%02d', $hour, $minute));
            }
        }

        if (null !== $result['start'] || null !== $result['end']) {
            $rawValues['time_range_raw'] = [
                'start' => $start,
                'end' => $end,
            ];
            $rawValues['time_range_type'] = 'ner';
        }

        return $result;
    }

    private function extractTimeContextFromNer(?array $nerStructured, array &$rawValues): ?string
    {
        if (null === $nerStructured || empty($nerStructured['time_context'])) {
            return null;
        }

        $value = trim((string) $nerStructured['time_context']);
        if ('' === $value) {
            return null;
        }

        $rawValues['time_context_raw'] = $value;

        return $value;
    }

    private function extractFilmFromNer(?array $nerStructured, array &$rawValues): ?string
    {
        if (null === $nerStructured || empty($nerStructured['film'])) {
            return null;
        }

        $film = trim((string) $nerStructured['film']);
        if ('' === $film) {
            return null;
        }

        $rawValues['film_raw'] = $film;

        return $film;
    }

    private function extractLocationFromNer(?array $nerStructured, array &$rawValues): ?string
    {
        if (null === $nerStructured || empty($nerStructured['location'])) {
            return null;
        }

        $location = trim((string) $nerStructured['location']);
        if ('' === $location) {
            return null;
        }

        $rawValues['location_raw'] = $location;

        return $location;
    }

    private function extractFromContext(string $text, array $history, array &$rawValues): array
    {
        if (empty($history)) {
            return [];
        }

        $lastMessage = end($history);
        if ('assistant' !== ($lastMessage['role'] ?? '')) {
            return [];
        }

        $content = $lastMessage['content'] ?? '';

        if (str_contains($content, 'Quel film recherchez-vous')) {
            if (mb_strlen($text) < 50) {
                $rawValues['film_raw'] = $text;
                return ['film' => trim($text, ".!? \t\n\r\0\x0B")];
            }
        }

        if (str_contains($content, 'Dans quelle salle')) {
            if (mb_strlen($text) < 50) {
                $rawValues['location_raw'] = $text;
                return ['location' => trim($text, ".!? \t\n\r\0\x0B")];
            }
        }

        if (str_contains($content, 'Pour quelle date souhaitez-vous')) {
        }

        if (str_contains($content, 'À quelle heure précisément')) {
        }

        return [];
    }

    private function extractDate(string $text, array &$rawValues): ?\DateTimeInterface
    {
        $today = new \DateTimeImmutable('today');

        foreach (self::DATE_PATTERNS as $pattern => $type) {
            if (preg_match($pattern, $text, $matches)) {
                $rawValues['date_raw'] = $matches[0];
                $rawValues['date_type'] = $type;

                return match ($type) {
                    'today' => $today,
                    'tomorrow' => $today->modify('+1 day'),
                    'day_after_tomorrow' => $today->modify('+2 days'),
                    'weekday' => $this->getNextWeekday($matches[1], $today),
                    'numeric' => $this->parseNumericDate($matches),
                    'textual' => $this->parseTextualDate($matches),
                    default => null,
                };
            }
        }

        return null;
    }

    private function getNextWeekday(string $weekday, \DateTimeImmutable $from): \DateTimeInterface
    {
        $targetDay = self::WEEKDAYS_FR[mb_strtolower($weekday)] ?? 1;
        $currentDay = (int) $from->format('N');

        $daysToAdd = $targetDay - $currentDay;
        if ($daysToAdd <= 0) {
            $daysToAdd += 7;
        }

        return $from->modify("+{$daysToAdd} days");
    }

    private function parseNumericDate(array $matches): ?\DateTimeInterface
    {
        $day = (int) $matches[1];
        $month = (int) $matches[2];
        $year = isset($matches[3]) && '' !== $matches[3]
            ? $this->normalizeYear((int) $matches[3])
            : (int) date('Y');

        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return new \DateTimeImmutable("{$year}-{$month}-{$day}");
    }

    private function parseTextualDate(array $matches): ?\DateTimeInterface
    {
        $day = (int) $matches[1];
        $month = self::MONTHS_FR[mb_strtolower($matches[2])] ?? null;

        if (null === $month) {
            return null;
        }

        $year = isset($matches[3]) && '' !== $matches[3]
            ? $this->normalizeYear((int) $matches[3])
            : (int) date('Y');

        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return new \DateTimeImmutable("{$year}-{$month}-{$day}");
    }

    private function normalizeYear(int $year): int
    {
        if ($year < 100) {
            return 2000 + $year;
        }

        return $year;
    }

    private function extractTime(string $text, array &$rawValues): ?\DateTimeInterface
    {
        if (preg_match('/\bmidi\b/iu', $text)) {
            $rawValues['time_raw'] = 'midi';

            return new \DateTimeImmutable('12:00');
        }

        if (preg_match('/\bminuit\b/iu', $text)) {
            $rawValues['time_raw'] = 'minuit';

            return new \DateTimeImmutable('00:00');
        }

        if (preg_match('/\b(\d{1,2})[h:](\d{2})?\b/i', $text, $matches)) {
            $hour = (int) $matches[1];
            $minute = isset($matches[2]) ? (int) $matches[2] : 0;

            if ($hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
                $rawValues['time_raw'] = $matches[0];

                return new \DateTimeImmutable(sprintf('%02d:%02d', $hour, $minute));
            }
        }

        if (preg_match('/\b(\d{1,2})\s*heures?\b/i', $text, $matches)) {
            $hour = (int) $matches[1];

            if ($hour >= 0 && $hour <= 23) {
                $rawValues['time_raw'] = $matches[0];

                return new \DateTimeImmutable(sprintf('%02d:00', $hour));
            }
        }

        return null;
    }

    private function extractFilm(string $text, array &$rawValues): ?string
    {
        $patterns = [
            '/(?:le\s+)?film\s+["\«\"]([^"\»\"]+)["\»\"]/iu',
            '/(?:le\s+)?film\s+([A-Z][A-Za-zÀ-ÿ\s\-\']+?)(?:\s+(?:à|dans|le|passe|est|sera|où|quand|\?))/iu',
            '/["\«\"]([^"\»\"]+)["\»\"](?:\s+(?:passe|est\s+projeté|sera))/iu',
            '/(?:où|quand)\s+(?:passe|est\s+projeté)\s+(?:le\s+film\s+)?["\«\"]?([^"\»\"\?]+?)["\»\"]?\s*\??$/iu',
            '/séances?\s+(?:du\s+film\s+|de\s+)["\«\"]?([^"\»\"\?]+?)["\»\"]?\s*\??$/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $film = trim($matches[1]);
                if (mb_strlen($film) >= 2 && mb_strlen($film) <= 100) {
                    $rawValues['film_raw'] = $film;

                    return $film;
                }
            }
        }

        return null;
    }

    private function extractLocation(string $text, array &$rawValues): ?string
    {
        $patterns = [
            '/(?:dans\s+la\s+|à\s+la\s+)?salle\s+["\«\"]?([^"\»\"\?]+?)["\»\"]?(?:\s+(?:à|le|\?|$))/iu',
            '/salle\s+([A-Za-zÀ-ÿ0-9\s\-]+?)(?:\s*\?|$)/iu',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $location = trim($matches[1]);
                if (mb_strlen($location) >= 1 && mb_strlen($location) <= 100) {
                    $rawValues['location_raw'] = $location;

                    return $location;
                }
            }
        }

        return null;
    }

    private function extractTimeRange(string $text, array &$rawValues): array
    {
        $result = ['start' => null, 'end' => null];

        if (preg_match('/(?:entre|de)\s+(\d{1,2})[h:](\d{2})?\s*(?:et|à|a)\s*(\d{1,2})[h:](\d{2})?/iu', $text, $matches)) {
            $startHour = (int) $matches[1];
            $startMin = isset($matches[2]) && '' !== $matches[2] ? (int) $matches[2] : 0;
            $endHour = (int) $matches[3];
            $endMin = isset($matches[4]) && '' !== $matches[4] ? (int) $matches[4] : 0;

            if ($this->isValidHour($startHour, $startMin) && $this->isValidHour($endHour, $endMin)) {
                $result['start'] = new \DateTimeImmutable(sprintf('%02d:%02d', $startHour, $startMin));
                $result['end'] = new \DateTimeImmutable(sprintf('%02d:%02d', $endHour, $endMin));
                $rawValues['time_range_raw'] = $matches[0];
                $rawValues['time_range_type'] = 'between';
            }

            return $result;
        }

        if (preg_match('/(?:apr[eè]s)\s+(\d{1,2})[h:](\d{2})?/iu', $text, $matches)) {
            $hour = (int) $matches[1];
            $min = isset($matches[2]) && '' !== $matches[2] ? (int) $matches[2] : 0;

            if ($this->isValidHour($hour, $min)) {
                $result['start'] = new \DateTimeImmutable(sprintf('%02d:%02d', $hour, $min));
                $result['end'] = new \DateTimeImmutable('23:59');
                $rawValues['time_range_raw'] = $matches[0];
                $rawValues['time_range_type'] = 'after';
            }

            return $result;
        }

        if (preg_match('/avant\s+(\d{1,2})[h:](\d{2})?/iu', $text, $matches)) {
            $hour = (int) $matches[1];
            $min = isset($matches[2]) && '' !== $matches[2] ? (int) $matches[2] : 0;

            if ($this->isValidHour($hour, $min)) {
                $result['start'] = new \DateTimeImmutable('00:00');
                $result['end'] = new \DateTimeImmutable(sprintf('%02d:%02d', $hour, $min));
                $rawValues['time_range_raw'] = $matches[0];
                $rawValues['time_range_type'] = 'before';
            }

            return $result;
        }

        return $result;
    }

    private function extractTimeContext(string $text, array &$rawValues): ?string
    {
        $contexts = [
            'ce_soir' => '/\b(?:ce\s+)?soir\b/iu',
            'cet_apres_midi' => '/\b(?:cet\s+)?apr[eè]s[- ]?midi\b/iu',
            'ce_matin' => '/\b(?:ce\s+)?matin\b/iu',
            'maintenant' => '/\b(?:maintenant|en\s+ce\s+moment|actuellement)\b/iu',
            'tout_de_suite' => '/\b(?:tout\s+de\s+suite|immédiatement)\b/iu',
        ];

        foreach ($contexts as $contextType => $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $rawValues['time_context_raw'] = $matches[0];

                return $contextType;
            }
        }

        return null;
    }

    public function getTimeRangeForContext(string $context): array
    {
        return match ($context) {
            'ce_matin' => [
                'start' => new \DateTimeImmutable('06:00'),
                'end' => new \DateTimeImmutable('12:00'),
            ],
            'cet_apres_midi' => [
                'start' => new \DateTimeImmutable('12:00'),
                'end' => new \DateTimeImmutable('18:00'),
            ],
            'ce_soir' => [
                'start' => new \DateTimeImmutable('18:00'),
                'end' => new \DateTimeImmutable('23:59'),
            ],
            'maintenant', 'tout_de_suite' => [
                'start' => new \DateTimeImmutable('-30 minutes'),
                'end' => new \DateTimeImmutable('+30 minutes'),
            ],
            default => [
                'start' => new \DateTimeImmutable('00:00'),
                'end' => new \DateTimeImmutable('23:59'),
            ],
        };
    }

    private function isValidHour(int $hour, int $minute): bool
    {
        return $hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59;
    }
}
