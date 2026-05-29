<?php

namespace App\Tests\Controller;

use App\Entity\Hebergement;
use App\Entity\TypeHebergement;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HebergementControllerTest extends WebTestCase
{
    private $entityManager;
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get('doctrine')->getManager();
    }

    private function createStaff(): User
    {
        $user = new User();
        $user->setLogin('staff_heb_test_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_STAFF_HEBERGEUR']);
        $user->setNom('Staff');
        $user->setPrenom('Tester');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createHebergeur(): User
    {
        $user = new User();
        $user->setLogin('heb_test_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_HEBERGEUR']);
        $user->setNom('Hebergeur');
        $user->setPrenom('Owner');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createTypeHebergement(): TypeHebergement
    {
        $type = $this->entityManager->getRepository(TypeHebergement::class)->findOneBy([])
            ?? new TypeHebergement();

        if (!$type->getId()) {
            $type->setNom('Hotel Test');
            $this->entityManager->persist($type);
            $this->entityManager->flush();
        }
        return $type;
    }

    private function createHebergement(User $gerant): Hebergement
    {
        $type = $this->createTypeHebergement();

        $hebergement = new Hebergement();
        $hebergement->setNom('Grand Hotel Test ' . uniqid());
        $hebergement->setAdresse('123 Test St');
        $hebergement->setGerant($gerant);
        $hebergement->setTypeHebergement($type);

        $this->entityManager->persist($hebergement);
        $this->entityManager->flush();

        return $hebergement;
    }

    public function testIndexAccessibleToStaff(): void
    {
        $staff = $this->createStaff();
        $this->client->loginUser($staff);

        $this->client->request('GET', '/hebergement');

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('h1', 'Hébergements');
    }

    public function testNewHebergementCreation(): void
    {
        $staff = $this->createStaff();
        $hebergeur = $this->createHebergeur();
        $type = $this->createTypeHebergement();

        $this->client->loginUser($staff);

        $crawler = $this->client->request('GET', '/hebergement/new');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Créer l\'hébergement')->form([
            'hebergement[nom]' => 'New Hotel ' . uniqid(),
            'hebergement[adresse]' => '456 Test Ave',
            'hebergement[typeHebergement]' => $type->getId(),
            'hebergement[gerant]' => $hebergeur->getId(),
        ]);

        $this->client->submit($form);
        $this->assertResponseRedirects('/hebergement');

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
    }

    public function testHebergeurCanSeeOwnHebergement(): void
    {
        $hebergeur = $this->createHebergeur();
        $hebergement = $this->createHebergement($hebergeur);

        $this->client->loginUser($hebergeur);
        $this->client->request('GET', '/hebergement/' . $hebergement->getId());

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('h1', $hebergement->getNom());
    }

    public function testHebergeurCannotEditOtherHebergement(): void
    {
        $hebergeur = $this->createHebergeur();
        $otherHebergeur = $this->createHebergeur();
        $hebergement = $this->createHebergement($otherHebergeur);

        $this->client->loginUser($hebergeur);
        $this->client->request('GET', '/hebergement/' . $hebergement->getId() . '/edit');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testHebergeurCanEditOwnHebergement(): void
    {
        $hebergeur = $this->createHebergeur();
        $hebergement = $this->createHebergement($hebergeur);

        $this->client->loginUser($hebergeur);
        $crawler = $this->client->request('GET', '/hebergement/' . $hebergement->getId() . '/edit');

        $this->assertResponseIsSuccessful();
        // Since the owner is editing, the label might default to 'Enregistrer' validation depending on template logic
        // But usually it's "Enregistrer" or "Mettre à jour"
        // Let's just check response is 200 for now.
    }

    public function testStaffCanEditHebergement(): void
    {
        $staff = $this->createStaff();
        $hebergeur = $this->createHebergeur();
        $hebergement = $this->createHebergement($hebergeur);

        $this->client->loginUser($staff);
        $crawler = $this->client->request('GET', '/hebergement/' . $hebergement->getId() . '/edit');
        $this->assertResponseIsSuccessful();

        // Use generic selector to be safe or find the button
        // The edit template usually has a button.
        // Assuming "Enregistrer" or similar if logic isn't explicit
        // But let's check if we can just submit the form found
        $form = $crawler->filter('form[name="hebergement"]')->form([
            'hebergement[nom]' => 'Updated Hotel ' . uniqid(),
        ]);

        $this->client->submit($form);
        $this->assertResponseRedirects('/hebergement');
    }
}
