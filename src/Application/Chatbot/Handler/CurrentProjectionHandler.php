<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;

class CurrentProjectionHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::GET_CURRENT_PROJECTION;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return [];
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $now = new \DateTimeImmutable();
        $currentDate = $now->format('Y-m-d');
        $currentTime = $now;

        $qb = $this->projectionRepository->createQueryBuilder('c')
            ->join('c.seance', 's')
            ->join('s.film', 'f')
            ->join('s.salle', 'sa')
            ->where('DATE(c.debut) = :date')
            ->andWhere('c.debut <= :now')
            ->andWhere('c.fin >= :now')
            ->setParameter('date', $currentDate)
            ->setParameter('now', $currentTime)
            ->orderBy('c.debut', 'ASC');

        $projections = $qb->getQuery()->getResult();

        if (null !== $params->location) {
            $projections = array_filter($projections, function ($projection) use ($params) {
                $salleName = $projection->getSeance()->getSalle()->getNom();

                return false !== mb_stripos($salleName, $params->location);
            });
            $projections = array_values($projections);
        }

        $results = [];
        foreach ($projections as $projection) {
            $seance = $projection->getSeance();
            $results[] = [
                'film' => $seance->getFilm()->getTitre(),
                'salle' => $seance->getSalle()->getNom(),
                'heure_debut' => $projection->getDebut()->format('H:i'),
                'heure_fin' => $projection->getFin()->format('H:i'),
                'date' => $projection->getDebut()->format('d/m/Y'),
            ];
        }

        return $this->responseBuilder->buildCurrentProjectionResults(
            $results,
            $now,
            [
                'location_filter' => $params->location,
            ]
        );
    }
}
