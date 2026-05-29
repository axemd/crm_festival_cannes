<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ParameterExtractor;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;

class CountProjectionsHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
        private readonly ParameterExtractor $parameterExtractor,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::COUNT_PROJECTIONS;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        if (null === $params->date && null === $params->timeContext) {
            return ['date'];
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
        $timeStart = $params->timeStart;
        $timeEnd = $params->timeEnd;
        if (null !== $params->timeContext && null === $timeStart) {
            $range = $this->parameterExtractor->getTimeRangeForContext($params->timeContext);
            $timeStart = $range['start'];
            $timeEnd = $range['end'];
        }
        $qb = $this->projectionRepository->createQueryBuilder('c')
            ->select('COUNT(DISTINCT c.id) as total_projections')
            ->addSelect('COUNT(DISTINCT f.id) as total_films')
            ->join('c.seance', 's')
            ->join('s.film', 'f')
            ->join('s.salle', 'sa')
            ->where('DATE(c.debut) = :date')
            ->setParameter('date', $date->format('Y-m-d'));
        if (null !== $timeStart) {
            $startDateTime = \DateTimeImmutable::createFromFormat(
                'Y-m-d H:i',
                $date->format('Y-m-d') . ' ' . $timeStart->format('H:i')
            );
            $qb->andWhere('c.debut >= :timeStart')
                ->setParameter('timeStart', $startDateTime);
        }
        if (null !== $timeEnd) {
            $endDateTime = \DateTimeImmutable::createFromFormat(
                'Y-m-d H:i',
                $date->format('Y-m-d') . ' ' . $timeEnd->format('H:i')
            );
            $qb->andWhere('c.debut <= :timeEnd')
                ->setParameter('timeEnd', $endDateTime);
        }
        if (null !== $params->location) {
            $qb->andWhere('LOWER(sa.nom) LIKE LOWER(:location)')
                ->setParameter('location', '%' . $params->location . '%');
        }
        $result = $qb->getQuery()->getSingleResult();

        return $this->responseBuilder->buildCountResults(
            (int) $result['total_projections'],
            (int) $result['total_films'],
            $date,
            [
                'time_start' => $timeStart?->format('H:i'),
                'time_end' => $timeEnd?->format('H:i'),
                'time_context' => $params->timeContext,
                'location_filter' => $params->location,
            ]
        );
    }
}
