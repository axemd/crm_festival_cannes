<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Vip;
use App\Entity\NiveauPriseEnCharge;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class EchangeControllerFilterTest extends WebTestCase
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
        $user->setLogin('staff_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_STAFF']);
        $user->setNom('Staff');
        $user->setPrenom('General');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createStaffHeb(): User
    {
        $user = new User();
        $user->setLogin('staff_heb_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_STAFF_HEBERGEUR']);
        $user->setNom('Staff');
        $user->setPrenom('Heb');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createStaffVip(): User
    {
        $user = new User();
        $user->setLogin('staff_vip_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_STAFF_VIP']);
        $user->setNom('Staff');
        $user->setPrenom('Vip');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createVip(): User
    {
        // Try to find existing Niveau or create one
        $niveau = $this->entityManager->getRepository(NiveauPriseEnCharge::class)->findOneBy([])
            ?? new NiveauPriseEnCharge();

        if (!$niveau->getId()) {
            $niveau->setLibelle('Test Niveau');
            $this->entityManager->persist($niveau);
        }

        $user = new Vip();
        $user->setLogin('vip_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_VIP']);
        $user->setNom('Vip');
        $user->setPrenom('Tester');
        $user->setFonction('Test Funktion');
        $user->setNationalite('Test Nat');
        $user->setCoefficientImportance(1);
        $user->setNiveauPriseEnCharge($niveau);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createHebergeur(): User
    {
        $user = new User();
        $user->setLogin('heb_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_HEBERGEUR']);
        $user->setNom('Hebergeur');
        $user->setPrenom('Tester');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    public function testHebergeurCanOnlySeeStaffHeb(): void
    {
        $currentUser = $this->createHebergeur();
        $staffHeb = $this->createStaffHeb();
        $staffVip = $this->createStaffVip();
        $staffGeneral = $this->createStaff();

        $this->client->loginUser($currentUser);
        $crawler = $this->client->request('GET', '/echange/new');

        $this->assertResponseIsSuccessful();

        $select = $crawler->filter('select#echange_destinataire');

        // Assert Staff Heb IS present
        // The value attribute is the ID
        $this->assertGreaterThan(0, $select->filter('option[value="' . $staffHeb->getId() . '"]')->count(), 'Staff Hebergeur should be visible');

        // Assert Staff VIP is NOT present (Strict filtering)
        $this->assertEquals(0, $select->filter('option[value="' . $staffVip->getId() . '"]')->count(), 'Staff VIP should NOT be visible');

        // Assert Generic Staff is NOT present (Strict filtering)
        $this->assertEquals(0, $select->filter('option[value="' . $staffGeneral->getId() . '"]')->count(), 'General Staff should NOT be visible');
    }

    public function testVipCanSeeRelevantStaff(): void
    {
        $currentUser = $this->createVip();
        $staffHeb = $this->createStaffHeb();
        $staffVip = $this->createStaffVip();
        $staffGeneral = $this->createStaff();

        $this->client->loginUser($currentUser);
        $crawler = $this->client->request('GET', '/echange/new');

        $this->assertResponseIsSuccessful();

        // Check for Recipient Type selector presence
        $this->assertGreaterThan(0, $crawler->filter('.recipient-type-selector')->count(), 'Recipient Type selector should be present for VIP');

        $select = $crawler->filter('select#echange_destinataire');

        // Verify Staff VIP is present (available in DOM, filtered by JS)
        $this->assertGreaterThan(0, $select->filter('option[value="' . $staffVip->getId() . '"]')->count(), 'Staff VIP should be in DOM');

        // Verify Staff Heb is present (available in DOM, filtered by JS)
        $this->assertGreaterThan(0, $select->filter('option[value="' . $staffHeb->getId() . '"]')->count(), 'Staff Hebergeur should be in DOM');

        // Verify Generic Staff is NOT present (Strict filtering)
        $this->assertEquals(0, $select->filter('option[value="' . $staffGeneral->getId() . '"]')->count(), 'General Staff should NOT be visible');
    }

    public function testStaffCanSeeEveryone(): void
    {
        $currentUser = $this->createStaff();
        $targetUser = $this->createHebergeur();

        $this->client->loginUser($currentUser);
        $crawler = $this->client->request('GET', '/echange/new');

        $this->assertResponseIsSuccessful();

        // Check Recipient Type selector is ABSENT
        $this->assertEquals(0, $crawler->filter('.recipient-type-selector')->count(), 'Recipient Type selector should NOT be present for Staff');

        $select = $crawler->filter('select#echange_destinataire');

        // Target is visible
        $this->assertGreaterThan(0, $select->filter('option[value="' . $targetUser->getId() . '"]')->count());
    }
}
