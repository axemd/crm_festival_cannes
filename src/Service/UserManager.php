<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Vip;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserManager
{
    private $entityManager;
    private $passwordHasher;
    private $photoUploader;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        PhotoUploader $photoUploader
    ) {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
        $this->photoUploader = $photoUploader;
    }

    public function saveUser(User $user, ?string $plainPassword = null, ?UploadedFile $photoFile = null): void
    {
        if ($plainPassword) {
            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $plainPassword)
            );
        }

        if ($photoFile) {
            
            if ($user->getPhoto()) {
                $this->photoUploader->remove($user->getPhoto());
            }

            $newFilename = $this->photoUploader->upload($photoFile);
            $user->setPhoto($newFilename);
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }



    public function deleteUser(User $user): void
    {
        if ($user->getPhoto()) {
            $this->photoUploader->remove($user->getPhoto());
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }
}
