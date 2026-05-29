<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ParameterExtractor;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\ProjectionRepository;

class SearchProjectionHandler implements IntentHandlerInterface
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
        return [];
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $date = $params->date;
        $timeStart = $params->timeStart;
        $timeEnd = $params->timeEnd;

        if (null !== $params->timeContext && null === $timeStart && null === $timeEnd) {
            $range = $this->parameterExtractor->getTimeRangeForContext($params->timeContext);
            $timeStart = $range['start'];
            $timeEnd = $range['end'];
        }

        $rows = $this->projectionRepository->searchForChatbot(
            date: $date,
            time: $params->time,
            timeStart: $timeStart,
            timeEnd: $timeEnd,
            film: $params->film,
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
                'searched_date' => $date?->format('d/m/Y'),
                'searched_time' => $params->time?->format('H:i'),
                'searched_film' => $params->film,
                'searched_location' => $params->location,
                'time_start' => $timeStart?->format('H:i'),
                'time_end' => $timeEnd?->format('H:i'),
                'time_context' => $params->timeContext,
            ]
        );
    }
}
