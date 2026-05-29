<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Application\Chatbot\Service\SimilarityCalculator;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\FilmRepository;
use App\Repository\ProjectionRepository;

class ProjectionByFilmHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly FilmRepository $filmRepository,
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
        private readonly SimilarityCalculator $similarityCalculator,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::SEARCH_PROJECTION_BY_FILM;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return $params->getMissingParameters(['film']);
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $missing = $this->getMissingParameters($params);

        if (!empty($missing)) {
            return $this->responseBuilder->buildClarificationRequest($missing, $this->getIntent());
        }

        $film = $this->findFilmByTitle($params->film);

        if (null === $film) {
            $suggestions = $this->findSimilarFilms($params->film, 3);

            if (!empty($suggestions)) {
                return $this->responseBuilder->buildFilmNotFoundWithSuggestions(
                    $params->film,
                    $suggestions
                );
            }

            return $this->responseBuilder->buildFilmNotFound($params->film);
        }

        $rows = $this->projectionRepository->searchByFilmForChatbot(
            date: $params->date,
            film: $film->getTitre(),
            time: $params->time,
            timeStart: $params->timeStart,
            timeEnd: $params->timeEnd,
            location: $params->location,
        );

        $results = array_map(static function (array $row): array {
            return [
                'film' => (string) $row['film'],
                'salle' => (string) $row['salle'],
                'heure_debut' => (new \DateTimeImmutable((string) $row['debut']))->format('H:i'),
                'heure_fin' => (new \DateTimeImmutable((string) $row['fin']))->format('H:i'),
                'date' => (new \DateTimeImmutable((string) $row['debut']))->format('d/m/Y'),
            ];
        }, $rows);

        return $this->responseBuilder->buildProjectionResults(
            $results,
            $this->getIntent(),
            [
                'searched_film' => $params->film,
                'matched_film' => $film->getTitre(),
                'date_filter' => $params->date?->format('d/m/Y'),
            ]
        );
    }

    private function findFilmByTitle(string $searchTitle): ?\App\Domain\Film\Entity\Film
    {
        $films = $this->filmRepository->createQueryBuilder('f')
            ->where('LOWER(f.titre) = LOWER(:titre)')
            ->setParameter('titre', $searchTitle)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        if (!empty($films)) {
            return $films[0];
        }

        $films = $this->filmRepository->createQueryBuilder('f')
            ->where('LOWER(f.titre) LIKE LOWER(:titre)')
            ->setParameter('titre', '%' . $searchTitle . '%')
            ->getQuery()
            ->getResult();

        if (1 === count($films)) {
            return $films[0];
        }

        $allFilms = $this->filmRepository->findAll();
        $bestMatch = null;
        $bestScore = 0.0;

        foreach ($allFilms as $film) {
            $score = $this->similarityCalculator->jaroWinkler($searchTitle, $film->getTitre());

            if ($score > $bestScore && $score >= 0.85) {
                $bestScore = $score;
                $bestMatch = $film;
            }
        }

        return $bestMatch;
    }

    private function findSimilarFilms(string $searchTitle, int $limit = 3): array
    {
        $allFilms = $this->filmRepository->findAll();
        $scored = [];

        foreach ($allFilms as $film) {
            $score = $this->similarityCalculator->combinedScore($searchTitle, $film->getTitre());

            if ($score >= 0.5) {
                $scored[] = [
                    'titre' => $film->getTitre(),
                    'score' => $score,
                ];
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_map(
            fn($item) => $item['titre'],
            array_slice($scored, 0, $limit)
        );
    }
}
