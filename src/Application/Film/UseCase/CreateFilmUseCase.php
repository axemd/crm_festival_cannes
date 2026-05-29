<?php

namespace App\Application\Film\UseCase;

use App\Application\Film\DTO\FilmDTO;
use App\Domain\Film\Entity\Film;
use Doctrine\ORM\EntityManagerInterface;

class CreateFilmUseCase
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function execute(FilmDTO $dto): Film
    {
        $film = new Film();
        $film->setTitre($dto->titre);
        $film->setAnneeProduction($dto->anneeProduction);
        $film->setAnneeSortie($dto->anneeSortie);
        $film->setDuree($dto->duree);
        $film->setSynopsis($dto->synopsis);
        $film->setSelection($dto->selection);
        $film->setRealisateur($dto->realisateur);

        $this->entityManager->persist($film);
        $this->entityManager->flush();

        return $film;
    }
}
