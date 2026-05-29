<?php

namespace App\Security;

use App\Entity\Hebergement;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Bundle\SecurityBundle\Security;

class HebergementVoter extends Voter
{
    public const EDIT = 'EDIT';
    public const DELETE = 'DELETE';

    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof Hebergement;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        
        $hebergement = $subject;

        
        if ($this->security->isGranted('ROLE_STAFF_HEBERGEUR') || $this->security->isGranted('ROLE_STAFF_VIP')) {
            return true;
        }

        
        if ($this->security->isGranted('ROLE_HEBERGEUR')) {
            
            return $hebergement->getGerant() === $user;
        }

        return false;
    }
}
