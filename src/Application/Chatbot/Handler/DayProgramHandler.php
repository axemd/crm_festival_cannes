<?php

namespace App\Application\Chatbot\Handler;

use App\Application\Chatbot\DTO\ChatResponse;
use App\Application\Chatbot\DTO\ExtractedParameters;
use App\Application\Chatbot\Service\ResponseBuilder;
use App\Domain\Chatbot\Intent\IntentEnum;
use App\Repository\SeanceRepository;

class DayProgramHandler implements IntentHandlerInterface
{
    public function __construct(
        private readonly SeanceRepository $seanceRepository,
        private readonly ResponseBuilder $responseBuilder,
    ) {
    }

    public function getIntent(): IntentEnum
    {
        return IntentEnum::GET_DAY_PROGRAM;
    }

    public function getMissingParameters(ExtractedParameters $params): array
    {
        return $params->getMissingParameters(['date']);
    }

    public function handle(ExtractedParameters $params): ChatResponse
    {
        $missing = $this->getMissingParameters($params);

        if (!empty($missing)) {
            return $this->responseBuilder->buildClarificationRequest($missing, $this->getIntent());
        }

        $qb = $this->seanceRepository->createQueryBuilder('s')
            ->join('s.film', 'f')
            ->join('s.salle', 'sa')
            ->leftJoin('s.projections', 'c')
            ->where('DATE(c.debut) = :date')
            ->setParameter('date', $params->date->format('Y-m-d'))
            ->orderBy('c.debut', 'ASC')
            ->addOrderBy('sa.nom', 'ASC');

        $seances = $qb->getQuery()->getResult();

        if (null !== $params->location) {
            $seances = array_filter($seances, function ($seance) use ($params) {
                return false !== mb_stripos($seance->getSalle()->getNom(), $params->location);
            });
        }

        $programBySalle = [];
        foreach ($seances as $seance) {
            $salleName = $seance->getSalle()->getNom();

            if (!isset($programBySalle[$salleName])) {
                $programBySalle[$salleName] = [];
            }

            foreach ($seance->getProjections() as $projection) {
                $programBySalle[$salleName][] = [
                    'film' => $seance->getFilm()->getTitre(),
                    'heure_debut' => $projection->getDebut()->format('H:i'),
                    'heure_fin' => $projection->getFin()->format('H:i'),
                ];
            }
        }

        foreach ($programBySalle as $salle => &$projections) {
            usort($projections, fn($a, $b) => strcmp($a['heure_debut'], $b['heure_debut']));
        }

        return $this->responseBuilder->buildDayProgram(
            $programBySalle,
            $params->date,
            [
                'location_filter' => $params->location,
                'total_seances' => count($seances),
            ]
        );
    }
}
