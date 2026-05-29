<?php

namespace App\Repository;

use App\Domain\Film\Entity\Film;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class FilmRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Film::class);
    }

    /**
     * @return array<int, string>
     */
    public function findTitlesForGazetteer(): array
    {
        $rows = $this->createQueryBuilder('f')
            ->select('f.titre AS titre')
            ->where('f.titre IS NOT NULL')
            ->andWhere('f.titre != :empty')
            ->setParameter('empty', '')
            ->orderBy('f.titre', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): string => (string) $row['titre'], $rows));
    }

























}
