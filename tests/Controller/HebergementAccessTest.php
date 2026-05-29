<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HebergementAccessTest extends WebTestCase
{
    public function testVipCannotAccessHebergement(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get('doctrine')->getManager();

        // Create a VIP user
        $user = new User();
        $user->setLogin('test_vip_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_VIP']);
        // $user->setEmail('vip_' . uniqid() . '@test.com'); // User has no email field
        $user->setNom('Vip');
        $user->setPrenom('User');

        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);
        $client->request('GET', '/hebergement');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testHebergeurCanAccessHebergement(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $entityManager = $container->get('doctrine')->getManager();

        // Create a HEBERGEUR user
        $user = new User();
        $user->setLogin('test_hebergeur_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_HEBERGEUR']);
        // $user->setEmail('hebergeur_' . uniqid() . '@test.com');
        $user->setNom('Hebergeur');
        $user->setPrenom('User');

        $entityManager->persist($user);
        $entityManager->flush();

        $client->loginUser($user);
        $client->request('GET', '/hebergement');

        $this->assertResponseIsSuccessful();
    }
}
