<?php

namespace App\Application\Chatbot\Service;

use App\Repository\FilmRepository;
use App\Repository\SalleRepository;

class ChatbotGazetteerProvider
{
    public function __construct(
        private readonly FilmRepository $filmRepository,
        private readonly SalleRepository $salleRepository,
    ) {
    }

    /**
     * @return array{films: string[], locations: string[]}
     */
    public function build(): array
    {
        $films = $this->normalizeValues($this->filmRepository->findTitlesForGazetteer());
        $locations = $this->normalizeValues($this->salleRepository->findNamesForGazetteer());

        return [
            'films' => $films,
            'locations' => $locations,
        ];
    }

    /**
     * @param array<int, string> $values
     *
     * @return array<int, string>
     */
    private function normalizeValues(array $values): array
    {
        $clean = [];

        foreach ($values as $value) {
            $value = trim($value);
            if ('' === $value) {
                continue;
            }

            $clean[] = preg_replace('/\s+/', ' ', $value) ?? $value;
        }

        $clean = array_values(array_unique($clean));
        sort($clean, SORT_NATURAL | SORT_FLAG_CASE);

        return $clean;
    }
}

