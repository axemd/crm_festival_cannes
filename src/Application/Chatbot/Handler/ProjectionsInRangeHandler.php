<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ParameterExtractor;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;

class ProjectionsInRangeHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly ProjectionRepository $projectionRepository,
        private readonly ResponseBuilder $responseBuilder,
        private readonly ParameterExtractor $parameterExtractor,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::SEARCH_PROJECTION_BY_TIMESLOT;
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
        $rows = $this->projectionRepository->searchByTimeslotForChatbot(
            date: $date,
            time: $params->time,
            timeStart: $timeStart,
            timeEnd: $timeEnd,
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

        return $this->responseBuilder->buildProjectionsInRangeResults(
            $results,
            $date,
            $timeStart,
            $timeEnd,
            [
                'time_context' => $params->timeContext,
                'location_filter' => $params->location,
            ]
        );
    }
}
