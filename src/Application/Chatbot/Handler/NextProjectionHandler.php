<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;

class NextProjectionHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::GET_NEXT_PROJECTION;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return [];
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $now = new \DateTimeImmutable();
        $qb = $this->projectionRepository->createQueryBuilder('c')
            ->join('c.seance', 's')
            ->join('s.film', 'f')
            ->join('s.salle', 'sa')
            ->where('c.debut > :now')
            ->setParameter('now', $now)
            ->orderBy('c.debut', 'ASC');
        if (null !== $params->location) {
            $qb->andWhere('LOWER(sa.nom) LIKE LOWER(:location)')
                ->setParameter('location', '%' . $params->location . '%');
        }
        $qb->setMaxResults(5);
        $projections = $qb->getQuery()->getResult();
        $results = [];
        foreach ($projections as $projection) {
            $seance = $projection->getSeance();
            $results[] = [
                'film' => $seance->getFilm()->getTitre(),
                'salle' => $seance->getSalle()->getNom(),
                'heure_debut' => $projection->getDebut()->format('H:i'),
                'heure_fin' => $projection->getFin()->format('H:i'),
                'date' => $projection->getDebut()->format('d/m/Y'),
                'dans' => $this->calculateTimeUntil($now, $projection->getDebut()),
            ];
        }

        return $this->responseBuilder->buildNextProjectionResults(
            $results,
            $now,
            ['location_filter' => $params->location]
        );
    }

    private function calculateTimeUntil(\DateTimeInterface $from, \DateTimeInterface $to): string
    {
        $diff = $from->diff($to);
        if ($diff->days > 0) {
            return sprintf('dans %d jour%s', $diff->days, $diff->days > 1 ? 's' : '');
        }
        $totalMinutes = ($diff->h * 60) + $diff->i;
        if ($totalMinutes < 1) {
            return 'imminent';
        }
        if ($totalMinutes < 60) {
            return sprintf('dans %d min', $totalMinutes);
        }
        if (0 === $diff->i) {
            return sprintf('dans %dh', $diff->h);
        }

        return sprintf('dans %dh%02d', $diff->h, $diff->i);
    }
}
