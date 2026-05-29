<?php

namespace App\Application\Film\UseCase;

use App\Application\Film\DTO\FilmDTO;
use App\Domain\Film\Entity\Film;
use Doctrine\ORM\EntityManagerInterface;

class UpdateFilmUseCase
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function execute(Film $film, FilmDTO $dto): void
    {
        $film->setTitre($dto->titre);
        $film->setAnneeProduction($dto->anneeProduction);
        $film->setAnneeSortie($dto->anneeSortie);
        $film->setDuree($dto->duree);
        $film->setSynopsis($dto->synopsis);
        $film->setSelection($dto->selection);
        $film->setRealisateur($dto->realisateur);

        $this->entityManager->flush();
    }
}
