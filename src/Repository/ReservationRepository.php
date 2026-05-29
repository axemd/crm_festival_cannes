<?php

namespace App\Repository;

use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function isAvailable(\App\Entity\Hebergement $hebergement, int $jourDebut, int $jourFin, int $nombrePersonnes, ?Reservation $exclude = null): bool
    {
        
        $capacities = [];
        foreach ($hebergement->getPlaces() as $place) {
            $capacities[$place->getNombreJour()] = $place->getNombrePlace();
        }

        
        for ($day = $jourDebut; $day <= $jourFin; $day++) {
            $maxCapacity = $capacities[$day] ?? 0;
            if ($maxCapacity < $nombrePersonnes) {
                return false;
            }

            
            $qb = $this->createQueryBuilder('r')
                ->select('SUM(r.nombre_personne)')
                ->where('r.hebergement = :hebergementId')
                ->andWhere('r.jour_debut <= :day')
                ->andWhere('r.jour_fin >= :day')
                ->setParameter('hebergementId', $hebergement->getId())
                ->setParameter('day', $day);

            if ($exclude && $exclude->getId()) {
                $qb->andWhere('r.id != :excludeId')
                    ->setParameter('excludeId', $exclude->getId());
            }

            $currentOccupancy = (int) $qb->getQuery()->getSingleScalarResult();

            if (($currentOccupancy + $nombrePersonnes) > $maxCapacity) {
                return false;
            }
        }

        return true;
    }
}
