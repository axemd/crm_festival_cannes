<?php

namespace App\Repository;

use App\Entity\Salle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class SalleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Salle::class);
    }

    /**
     * @return array<int, string>
     */
    public function findNamesForGazetteer(): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('s.nom AS nom')
            ->where('s.nom IS NOT NULL')
            ->andWhere('s.nom != :empty')
            ->setParameter('empty', '')
            ->orderBy('s.nom', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_values(array_map(static fn (array $row): string => (string) $row['nom'], $rows));
    }

























}
