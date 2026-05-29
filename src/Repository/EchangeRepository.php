<?php

namespace App\Repository;

use App\Entity\Echange;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

use Doctrine\Persistence\ManagerRegistry;


class EchangeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Echange::class);
    }

    
    
    
    
    
    
    
    
    
    
    
    
    
    

    
    
    
    
    
    
    
    
    
    
    public function findThread(User $user1, User $user2): array
    {
        return $this->createQueryBuilder('e')
            ->where('(e.expediteur = :u1 AND e.destinataire = :u2) OR (e.expediteur = :u2 AND e.destinataire = :u1)')
            ->setParameter('u1', $user1)
            ->setParameter('u2', $user2)
            ->orderBy('e.id', 'ASC')

            ->getQuery()
            ->getResult();
    }
}

