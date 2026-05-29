<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;

class OrientationHelpHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::ORIENTATION_HELP;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        if (null === $params->time && null === $params->location) {
            return ['time'];
        }

        return [];
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $missing = $this->getMissingParameters($params);
        if (!empty($missing)) {
            return $this->responseBuilder->buildClarificationRequest($missing, $this->getIntent());
        }
        $date = $params->getEffectiveDate();
        $time = $params->time;
        $qb = $this->projectionRepository->createQueryBuilder('c')
            ->join('c.seance', 's')
            ->join('s.film', 'f')
            ->join('s.salle', 'sa')
            ->where('DATE(c.debut) = :date')
            ->setParameter('date', $date->format('Y-m-d'))
            ->orderBy('c.debut', 'ASC');
        if (null !== $time) {
            $searchDateTime = \DateTimeImmutable::createFromFormat(
                'Y-m-d H:i',
                $date->format('Y-m-d') . ' ' . $time->format('H:i')
            );
            $startSearch = $searchDateTime->modify('-15 minutes');
            $endSearch = $searchDateTime->modify('+15 minutes');
            $qb->andWhere('c.debut >= :start')
                ->andWhere('c.debut <= :end')
                ->setParameter('start', $startSearch)
                ->setParameter('end', $endSearch);
        }
        if (null !== $params->location) {
            $qb->andWhere('LOWER(sa.nom) LIKE LOWER(:location)')
                ->setParameter('location', '%' . $params->location . '%');
        }
        $projections = $qb->getQuery()->getResult();
        if (empty($projections)) {
            return $this->responseBuilder->buildOrientationNoResult($time, $params->location);
        }
        $results = [];
        foreach ($projections as $projection) {
            $seance = $projection->getSeance();
            $salle = $seance->getSalle();
            $results[] = [
                'film' => $seance->getFilm()->getTitre(),
                'salle' => $salle->getNom(),
                'capacite' => $salle->getCapacite(),
                'heure_debut' => $projection->getDebut()->format('H:i'),
                'heure_fin' => $projection->getFin()->format('H:i'),
                'date' => $projection->getDebut()->format('d/m/Y'),
            ];
        }

        return $this->responseBuilder->buildOrientationResults(
            $results,
            $time,
            [
                'location_filter' => $params->location,
                'date' => $date->format('d/m/Y'),
            ]
        );
    }
}
