<?php

namespace App\Application\Chatbot\Service;

use App\Repository\FilmRepository;
use App\Repository\SeanceRepository;

class ContextBuilder
{
    public function __construct(
        private readonly FilmRepository $filmRepository,
        private readonly SeanceRepository $seanceRepository,
    ) {
    }

    public function buildGlobalContext(): string
    {
        $today = new \DateTimeImmutable();
        $context = "Date actuelle : " . $today->format('d/m/Y H:i') . "\n\n";

        $films = $this->filmRepository->findAll();
        $context .= "FILMS DISPONIBLES :\n";
        foreach ($films as $film) {
            $context .= "- {$film->getTitre()} ({$film->getDuree()} min)\n";
        }
        $context .= "\n";

        $start = new \DateTime('today');
        $end = new \DateTime('tomorrow 23:59:59');

        $seances = $this->seanceRepository->findAll();

        $context .= "SÉANCES (48h) :\n";
        foreach ($seances as $seance) {
            foreach ($seance->getProjections() as $projection) {
                if ($projection->getDebut() >= $start && $projection->getDebut() <= $end) {
                    $context .= sprintf(
                        "- %s : %s à %s (Salle %s)\n",
                        $projection->getDebut()->format('d/m H:i'),
                        $seance->getFilm()->getTitre(),
                        $projection->getDebut()->format('H:i'),
                        $seance->getSalle()->getNom()
                    );
                }
            }
        }

        return $context;
    }
}
