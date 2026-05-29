<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityAccessTest extends WebTestCase
{
    private $entityManager;
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
    }

    private function createUser(string $role): User
    {
        $user = new User();
        $user->setLogin('user_' . strtolower($role) . '_' . uniqid());
        $user->setPassword('password');
        $user->setRoles([$role]);
        $user->setNom('User');
        $user->setPrenom(ucfirst(strtolower($role)));
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    public function testAnonymousRedirectedToLogin(): void
    {
        // /hebergement -> 302 to /login
        // /echange/ -> 302 to /login
        // /profile/ -> 302 to /login
        $this->client->request('GET', '/hebergement');
        $this->assertResponseRedirects('/login');

        $this->client->request('GET', '/echange/');
        $this->assertResponseRedirects('/login');

        $this->client->request('GET', '/profile/');
        $this->assertResponseRedirects('/login');
    }

    public function testHebergeurAccess(): void
    {
        $hebergeur = $this->createUser('ROLE_HEBERGEUR');
        $this->client->loginUser($hebergeur);

        // Can access hebergement
        $this->client->request('GET', '/hebergement');
        $this->assertResponseIsSuccessful();

        // Can access echange
        $this->client->request('GET', '/echange/');
        $this->assertResponseIsSuccessful();
    }

    public function testVipLimitedAccess(): void
    {
        $vip = $this->createUser('ROLE_VIP');
        $this->client->loginUser($vip);

        // Can access echange
        $this->client->request('GET', '/echange/');
        $this->assertResponseIsSuccessful();

        // CANNOT access hebergement
        $this->client->request('GET', '/hebergement');
        $this->assertResponseStatusCodeSame(403);
    }

    public function testStaffAccess(): void
    {
        $staff = $this->createUser('ROLE_STAFF');
        $this->client->loginUser($staff);

        // Can access echange
        $this->client->request('GET', '/echange/');
        $this->assertResponseIsSuccessful();

        // CANNOT access hebergement index
        $this->client->request('GET', '/hebergement');
        $this->assertResponseStatusCodeSame(403);
    }
}
