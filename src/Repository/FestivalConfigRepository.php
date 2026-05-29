<?php

namespace App\Repository;

use App\Entity\FestivalConfig;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FestivalConfigRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FestivalConfig::class);
    }

    public function getFestivalDates(): ?FestivalConfig
    {
        return $this->findOneBy(['cle' => 'festival_dates']);
    }
}

