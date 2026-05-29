<?php

namespace App\Repository;

use App\Entity\Action;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;


class ActionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Action::class);
    }

    
    public function findDiscussionActions($staff, $vip): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.staff = :staff')
            ->andWhere('a.vip = :vip')
            ->setParameter('staff', $staff)
            ->setParameter('vip', $vip)
            ->orderBy('a.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByVip($vip): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.vip = :vip')
            ->setParameter('vip', $vip)
            ->orderBy('a.dateCreation', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
