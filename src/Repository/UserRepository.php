<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;


class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    
    
    
    
    
    
    
    
    
    
    
    
    
    

    
    
    
    
    
    
    
    
    
    public function findStaffVipOnly(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%"ROLE_STAFF_VIP"%')
            ->orderBy('u.login', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findStaffHebergeurOnly(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%"ROLE_STAFF_HEBERGEUR"%')
            ->orderBy('u.login', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findHebergeursOnly(): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.roles LIKE :role_hebergement')
            ->setParameter('role_hebergement', '%"ROLE_HEBERGEUR"%')
            ->orderBy('u.login', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
