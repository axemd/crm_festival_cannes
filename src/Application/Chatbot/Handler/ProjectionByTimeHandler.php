<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;
use App\Repository\SeanceRepository;

class ProjectionByTimeHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly ProjectionRepository $projectionRepository,
        private readonly SeanceRepository $seanceRepository,
        private readonly ResponseBuilder $responseBuilder,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return $params->getMissingParameters(['date', 'time']);
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $missing = $this->getMissingParameters($params);

        if (!empty($missing)) {
            return $this->responseBuilder->buildClarificationRequest($missing, $this->getIntent());
        }

        $date = $params->date;
        $time = $params->time;

        $searchDateTime = \DateTimeImmutable::createFromFormat(
            'Y-m-d H:i',
            $date->format('Y-m-d') . ' ' . $time->format('H:i')
        );

        $startSearch = $searchDateTime->modify('-30 minutes');
        $endSearch = $searchDateTime->modify('+30 minutes');

        $projections = $this->projectionRepository->createQueryBuilder('c')
            ->join('c.seance', 's')
            ->join('s.film', 'f')
            ->join('s.salle', 'sa')
            ->where('c.debut >= :start')
            ->andWhere('c.debut <= :end')
            ->setParameter('start', $startSearch)
            ->setParameter('end', $endSearch)
            ->orderBy('c.debut', 'ASC')
            ->getQuery()
            ->getResult();

        if (null !== $params->location) {
            $projections = array_filter($projections, function ($projection) use ($params) {
                $salleName = $projection->getSeance()->getSalle()->getNom();

                return false !== mb_stripos($salleName, $params->location);
            });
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

        return $this->responseBuilder->buildProjectionResults(
            $results,
            $this->getIntent(),
            [
                'searched_time' => $time->format('H:i'),
                'searched_date' => $date->format('d/m/Y'),
                'location_filter' => $params->location,
            ]
        );
    }
}
