<?php

namespace App\Repository;

use App\Entity\Projection;
use Doctrine\DBAL\Types\Types;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class ProjectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Projection::class);
    }



    public function findOverlappingProjections(\DateTime $debut, \DateTime $fin, ?int $excludeId = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.debut < :fin')
            ->andWhere('c.fin > :debut')
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin);

        if (null !== $excludeId) {
            $qb->andWhere('c.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Recherche SQL dynamique mutualisée par les intents de recherche de projections.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchForChatbot(
        ?\DateTimeInterface $date = null,
        ?\DateTimeInterface $time = null,
        ?\DateTimeInterface $timeStart = null,
        ?\DateTimeInterface $timeEnd = null,
        ?string $film = null,
        ?string $location = null,
        int $timeToleranceMinutes = 30,
        int $limit = 50,
    ): array {
        $connection = $this->getEntityManager()->getConnection();
        $qb = $connection->createQueryBuilder();

        $qb
            ->select('p.id', 'p.debut', 'p.fin', 'f.titre AS film', 'sa.nom AS salle')
            ->from('projection', 'p')
            ->innerJoin('p', 'seance', 's', 's.id = p.seance_id')
            ->innerJoin('s', 'film', 'f', 'f.id = s.film_id')
            ->innerJoin('s', 'salle', 'sa', 'sa.id = s.salle_id')
            ->where('1 = 1')
            ->orderBy('p.debut', 'ASC')
            ->setMaxResults($limit);

        if (null !== $date) {
            $dayStart = (new \DateTimeImmutable($date->format('Y-m-d')))->setTime(0, 0, 0);
            $dayEnd = $dayStart->setTime(23, 59, 59);

            $qb
                ->andWhere('p.debut >= :dayStart')
                ->andWhere('p.debut <= :dayEnd')
                ->setParameter('dayStart', $dayStart, Types::DATETIME_IMMUTABLE)
                ->setParameter('dayEnd', $dayEnd, Types::DATETIME_IMMUTABLE);
        }

        if (null !== $film && '' !== trim($film)) {
            $qb->andWhere('LOWER(f.titre) LIKE LOWER(:film)')
                ->setParameter('film', '%' . trim($film) . '%');
        }

        if (null !== $location && '' !== trim($location)) {
            $qb->andWhere('LOWER(sa.nom) LIKE LOWER(:location)')
                ->setParameter('location', '%' . trim($location) . '%');
        }

        if (null !== $time) {
            $tolerance = max(1, $timeToleranceMinutes);

            if (null !== $date) {
                $searchDateTime = \DateTimeImmutable::createFromFormat(
                    'Y-m-d H:i',
                    $date->format('Y-m-d') . ' ' . $time->format('H:i')
                );
                $startWindow = $searchDateTime->modify(sprintf('-%d minutes', $tolerance));
                $endWindow = $searchDateTime->modify(sprintf('+%d minutes', $tolerance));

                $qb->andWhere('p.debut >= :timeWindowStart')
                    ->andWhere('p.debut <= :timeWindowEnd')
                    ->setParameter('timeWindowStart', $startWindow, Types::DATETIME_IMMUTABLE)
                    ->setParameter('timeWindowEnd', $endWindow, Types::DATETIME_IMMUTABLE);
            } else {
                $baseTime = \DateTimeImmutable::createFromFormat('H:i', $time->format('H:i'));
                $startWindow = $baseTime->modify(sprintf('-%d minutes', $tolerance))->format('H:i:s');
                $endWindow = $baseTime->modify(sprintf('+%d minutes', $tolerance))->format('H:i:s');

                $qb->andWhere('TIME(p.debut) >= :timeWindowStart')
                    ->andWhere('TIME(p.debut) <= :timeWindowEnd')
                    ->setParameter('timeWindowStart', $startWindow)
                    ->setParameter('timeWindowEnd', $endWindow);
            }
        }

        if (null !== $timeStart) {
            if (null !== $date) {
                $startDateTime = \DateTimeImmutable::createFromFormat(
                    'Y-m-d H:i',
                    $date->format('Y-m-d') . ' ' . $timeStart->format('H:i')
                );
                $qb->andWhere('p.debut >= :timeStart')
                    ->setParameter('timeStart', $startDateTime, Types::DATETIME_IMMUTABLE);
            } else {
                $qb->andWhere('TIME(p.debut) >= :timeStart')
                    ->setParameter('timeStart', $timeStart->format('H:i:s'));
            }
        }

        if (null !== $timeEnd) {
            if (null !== $date) {
                $endDateTime = \DateTimeImmutable::createFromFormat(
                    'Y-m-d H:i',
                    $date->format('Y-m-d') . ' ' . $timeEnd->format('H:i')
                );
                $qb->andWhere('p.debut <= :timeEnd')
                    ->setParameter('timeEnd', $endDateTime, Types::DATETIME_IMMUTABLE);
            } else {
                $qb->andWhere('TIME(p.debut) <= :timeEnd')
                    ->setParameter('timeEnd', $timeEnd->format('H:i:s'));
            }
        }

        return $qb->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchByFilmForChatbot(
        ?\DateTimeInterface $date,
        string $film,
        ?\DateTimeInterface $time = null,
        ?\DateTimeInterface $timeStart = null,
        ?\DateTimeInterface $timeEnd = null,
        ?string $location = null,
    ): array {
        return $this->searchForChatbot(
            date: $date,
            time: $time,
            timeStart: $timeStart,
            timeEnd: $timeEnd,
            film: $film,
            location: $location,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchByTimeslotForChatbot(
        ?\DateTimeInterface $date,
        ?\DateTimeInterface $time = null,
        ?\DateTimeInterface $timeStart = null,
        ?\DateTimeInterface $timeEnd = null,
        ?string $location = null,
    ): array {
        return $this->searchForChatbot(
            date: $date,
            time: $time,
            timeStart: $timeStart,
            timeEnd: $timeEnd,
            film: null,
            location: $location,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function searchByLocationForChatbot(
        ?\DateTimeInterface $date,
        string $location,
        ?\DateTimeInterface $time = null,
        ?\DateTimeInterface $timeStart = null,
        ?\DateTimeInterface $timeEnd = null,
        ?string $film = null,
    ): array {
        return $this->searchForChatbot(
            date: $date,
            time: $time,
            timeStart: $timeStart,
            timeEnd: $timeEnd,
            film: $film,
            location: $location,
        );
    }
}
