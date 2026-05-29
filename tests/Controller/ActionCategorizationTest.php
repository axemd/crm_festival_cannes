<?php

namespace App\Tests\Controller;

use App\Entity\Action;
use App\Entity\User;
use App\Entity\Vip;
use App\Entity\NiveauPriseEnCharge;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ActionCategorizationTest extends WebTestCase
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
        $user->setPrenom('User');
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
        $niveau = new NiveauPriseEnCharge();
        $niveau->setLibelle('Test Niveau');
        $this->entityManager->persist($niveau);

        $user = new Vip();
        $user->setLogin('vip_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_VIP']);
        $user->setNom('Vip');
        $user->setPrenom('User');
        $user->setFonction('Test Funktion');
        $user->setNationalite('Test Nat');
        $user->setCoefficientImportance(1);
        $user->setNiveauPriseEnCharge($niveau);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createAdmin(): User
    {
        $user = new User();
        $user->setLogin('admin_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_ADMIN']);
        $user->setNom('Admin');
        $user->setPrenom('User');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    public function testActionIndexGrouping(): void
    {
        $admin = $this->createAdmin();
        $vip = $this->createVip();
        $this->client->loginUser($admin);

        $contentVip = 'Action VIP Test ' . uniqid();
        $contentHeb = 'Action Heb Test ' . uniqid();

        // Create a VIP action
        $actionVip = new Action();
        $actionVip->setContenu($contentVip);
        $actionVip->setType(Action::TYPE_VIP);
        $actionVip->setVip($vip);
        $actionVip->setStaff($admin);
        $this->entityManager->persist($actionVip);

        // Create a Hebergement action
        $actionHeb = new Action();
        $actionHeb->setContenu($contentHeb);
        $actionHeb->setType(Action::TYPE_HEBERGEMENT);
        $actionHeb->setVip($vip);
        $actionHeb->setStaff($admin);
        $this->entityManager->persist($actionHeb);

        $this->entityManager->flush();

        $this->client->request('GET', '/action');

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('h2', 'Actions Staff VIP');
        $this->assertAnySelectorTextContains('h2', 'Actions Staff Hébergement');

        $this->assertAnySelectorTextContains('.action-content', $contentVip);
        $this->assertAnySelectorTextContains('.action-content', $contentHeb);
    }

    public function testAutoCategorizationInDiscussion(): void
    {
        $staff = $this->createStaff();
        $vip = $this->createVip();
        $content = 'Auto VIP Action ' . uniqid();

        $this->client->loginUser($staff);

        $this->client->request('POST', '/action/create-in-discussion', [
            'contactId' => $vip->getId(),
            'contenu' => $content
        ]);

        $this->assertResponseRedirects();

        $action = $this->entityManager->getRepository(Action::class)->findOneBy(['contenu' => $content]);
        $this->assertNotNull($action);
        $this->assertEquals(Action::TYPE_VIP, $action->getType());
        $this->assertEquals($vip->getId(), $action->getVip()->getId());
    }

    public function testStaffVipVisibility(): void
    {
        $staffVip = $this->createStaffVip();
        $vip = $this->createVip();
        $contentVip = 'Visible to VIP ' . uniqid();
        $contentHeb = 'Hidden from VIP ' . uniqid();

        // Create a VIP action
        $actionVip = new Action();
        $actionVip->setContenu($contentVip);
        $actionVip->setType(Action::TYPE_VIP);
        $actionVip->setVip($vip);
        $actionVip->setStaff($staffVip);
        $this->entityManager->persist($actionVip);

        // Create a Hebergement action
        $actionHeb = new Action();
        $actionHeb->setContenu($contentHeb);
        $actionHeb->setType(Action::TYPE_HEBERGEMENT);
        $actionHeb->setVip($vip);
        $actionHeb->setStaff($staffVip);
        $this->entityManager->persist($actionHeb);

        $this->entityManager->flush();

        $this->client->loginUser($staffVip);
        $this->client->request('GET', '/action');

        $this->assertResponseIsSuccessful();
        $this->assertAnySelectorTextContains('.action-content', $contentVip);
        $this->assertSelectorTextNotContains('.action-content', $contentHeb);
    }

    public function testStaffHebVisibility(): void
    {
        $staffHeb = $this->createStaffHeb();
        $vip = $this->createVip();
        $contentVip = 'Hidden from Heb ' . uniqid();
        $contentHeb = 'Visible to Heb ' . uniqid();

        // Create a VIP action
        $actionVip = new Action();
        $actionVip->setContenu($contentVip);
        $actionVip->setType(Action::TYPE_VIP);
        $actionVip->setVip($vip);
        $actionVip->setStaff($staffHeb);
        $this->entityManager->persist($actionVip);

        // Create a Hebergement action
        $actionHeb = new Action();
        $actionHeb->setContenu($contentHeb);
        $actionHeb->setType(Action::TYPE_HEBERGEMENT);
        $actionHeb->setVip($vip);
        $actionHeb->setStaff($staffHeb);
        $this->entityManager->persist($actionHeb);

        $this->entityManager->flush();

        $this->client->loginUser($staffHeb);
        $this->client->request('GET', '/action');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('.action-content', $contentVip);
        $this->assertAnySelectorTextContains('.action-content', $contentHeb);
    }

    public function testForcedTypeOnCreation(): void
    {
        $staffVip = $this->createStaffVip();
        $vip = $this->createVip();
        $content = 'Forced VIP Action ' . uniqid();
        $this->client->loginUser($staffVip);

        // Access the "new" page to get the form and CSRF token
        $crawler = $this->client->request('GET', '/action/new');
        $buttonCrawlerNode = $crawler->selectButton('Créer l\'action');

        $form = $buttonCrawlerNode->form([
            'action[contenu]' => $content,
            'action[vip]' => $vip->getId(),
        ]);
        // Unset checkbox to ensure it's false
        unset($form['action[effectuee]']);

        $this->client->submit($form);

        $this->assertResponseRedirects();

        $action = $this->entityManager->getRepository(Action::class)->findOneBy(['contenu' => $content]);
        $this->assertNotNull($action);
        $this->assertEquals(Action::TYPE_VIP, $action->getType());
        $this->assertEquals($vip->getId(), $action->getVip()->getId());
    }
}
