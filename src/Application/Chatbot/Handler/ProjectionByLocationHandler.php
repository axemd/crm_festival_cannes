<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Application\Chatbot\Service\SimilarityCalculator;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;
use App\Repository\SalleRepository;

class ProjectionByLocationHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly SalleRepository $salleRepository,
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
        private readonly SimilarityCalculator $similarityCalculator,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::SEARCH_PROJECTION_BY_LOCATION;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return $params->getMissingParameters(['location']);
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $missing = $this->getMissingParameters($params);

        if (!empty($missing)) {
            return $this->responseBuilder->buildClarificationRequest($missing, $this->getIntent());
        }

        $salle = $this->findSalleByName($params->location);

        if (null === $salle) {
            $suggestions = $this->findSimilarSalles($params->location, 3);

            if (!empty($suggestions)) {
                return $this->responseBuilder->buildSalleNotFoundWithSuggestions(
                    $params->location,
                    $suggestions
                );
            }

            return $this->responseBuilder->buildSalleNotFound($params->location);
        }

        $rows = $this->projectionRepository->searchByLocationForChatbot(
            date: $params->date,
            location: $salle->getNom(),
            time: $params->time,
            timeStart: $params->timeStart,
            timeEnd: $params->timeEnd,
            film: $params->film,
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
                'searched_location' => $params->location,
                'matched_salle' => $salle->getNom(),
                'date_filter' => $params->date?->format('d/m/Y'),
                'time_filter' => $params->time?->format('H:i'),
            ]
        );
    }

    private function findSalleByName(string $searchName): ?\App\Entity\Salle
    {
        $salles = $this->salleRepository->createQueryBuilder('s')
            ->where('LOWER(s.nom) = LOWER(:nom)')
            ->setParameter('nom', $searchName)
            ->setMaxResults(1)
            ->getQuery()
            ->getResult();

        if (!empty($salles)) {
            return $salles[0];
        }

        $salles = $this->salleRepository->createQueryBuilder('s')
            ->where('LOWER(s.nom) LIKE LOWER(:nom)')
            ->setParameter('nom', '%' . $searchName . '%')
            ->getQuery()
            ->getResult();

        if (1 === count($salles)) {
            return $salles[0];
        }

        $allSalles = $this->salleRepository->findAll();
        $bestMatch = null;
        $bestScore = 0.0;

        foreach ($allSalles as $salle) {
            $score = $this->similarityCalculator->jaroWinkler($searchName, $salle->getNom());

            if ($score > $bestScore && $score >= 0.85) {
                $bestScore = $score;
                $bestMatch = $salle;
            }
        }

        return $bestMatch;
    }

    private function findSimilarSalles(string $searchName, int $limit = 3): array
    {
        $allSalles = $this->salleRepository->findAll();
        $scored = [];

        foreach ($allSalles as $salle) {
            $score = $this->similarityCalculator->combinedScore($searchName, $salle->getNom());

            if ($score >= 0.4) {
                $scored[] = [
                    'nom' => $salle->getNom(),
                    'score' => $score,
                ];
            }
        }

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_map(
            fn($item) => $item['nom'],
            array_slice($scored, 0, $limit)
        );
    }
}
