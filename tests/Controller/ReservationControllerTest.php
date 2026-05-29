<?php

namespace App\Tests\Controller;

use App\Entity\Hebergement;
use App\Entity\NiveauPriseEnCharge;
use App\Entity\Reservation;
use App\Entity\TypeHebergement;
use App\Entity\User;
use App\Entity\Vip;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ReservationControllerTest extends WebTestCase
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
        $user->setLogin('staff_res_test_' . uniqid());
        $user->setPassword('password');
        $user->setRoles(['ROLE_STAFF_HEBERGEUR']);
        $user->setNom('Staff');
        $user->setPrenom('Reserver');
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }

    private function createVip(): Vip
    {
        $niveau = $this->entityManager->getRepository(NiveauPriseEnCharge::class)->findOneBy([])
            ?? new NiveauPriseEnCharge();

        if (!$niveau->getId()) {
            $niveau->setLibelle('Test Niveau');
            $this->entityManager->persist($niveau);
        }

        $vip = new Vip();
        $vip->setLogin('vip_res_test_' . uniqid());
        $vip->setPassword('password');
        $vip->setRoles(['ROLE_VIP']);
        $vip->setNom('Vip');
        $vip->setPrenom('Booker');
        $vip->setFonction('Actor');
        $vip->setNationalite('FR');
        $vip->setCoefficientImportance(1);
        $vip->setNiveauPriseEnCharge($niveau);

        $this->entityManager->persist($vip);
        $this->entityManager->flush();
        return $vip;
    }

    private function createHebergement(): Hebergement
    {
        $type = $this->entityManager->getRepository(TypeHebergement::class)->findOneBy([])
            ?? new TypeHebergement();
        if (!$type->getId()) {
            $type->setNom('Hotel Test');
            $this->entityManager->persist($type);
        }

        $gerant = new User();
        $gerant->setLogin('gerant_res_' . uniqid());
        $gerant->setPassword('password');
        $gerant->setNom('Gerant');
        $gerant->setPrenom('Test');
        $this->entityManager->persist($gerant);

        $hebergement = new Hebergement();
        $hebergement->setNom('Hotel Reservation Test ' . uniqid());
        $hebergement->setAdresse('789 Resort Blvd');
        $hebergement->setGerant($gerant);
        $hebergement->setTypeHebergement($type);

        // Add places for days 1 to 5
        for ($i = 1; $i <= 5; $i++) {
            $place = new \App\Entity\Place();
            $place->setNombreJour($i);
            $place->setNombrePlace(10);
            $place->setHebergement($hebergement);
            $this->entityManager->persist($place);
            $hebergement->addPlace($place);
        }

        $this->entityManager->persist($hebergement);
        $this->entityManager->flush();

        return $hebergement;
    }

    public function testNewReservationRequiresHebergementParam(): void
    {
        $staff = $this->createStaff();
        $this->client->loginUser($staff);

        $this->client->request('GET', '/reservation/new');

        // Should redirect to hebergement index because of missing param
        $this->assertResponseRedirects('/hebergement');
    }

    public function testNewReservationSubmission(): void
    {
        $staff = $this->createStaff();
        $vip = $this->createVip();
        $hebergement = $this->createHebergement();

        $this->client->loginUser($staff);

        $crawler = $this->client->request('GET', '/reservation/new', ['hebergement' => $hebergement->getId()]);
        $this->assertResponseIsSuccessful();

        $this->assertCount(1, $crawler->filter('form[name="reservation"]'), 'Reservation form not found');

        $button = $crawler->selectButton('Confirmer la réservation');
        $form = $button->form();

        // Explicitly set the values
        $form->setValues([
            'reservation[vip]' => $vip->getId(),
            'reservation[jour_debut]' => 1,
            'reservation[jour_fin]' => 3,
            'reservation[nombre_personne]' => 2,
        ]);

        // Manually ensure the URI has the query param if it's missing in the action
        $uri = $form->getUri();
        if (strpos($uri, 'hebergement=') === false) {
            $uri .= (strpos($uri, '?') === false ? '?' : '&') . 'hebergement=' . $hebergement->getId();
        }

        // We can request directly with the values to be safe
        $this->client->request($form->getMethod(), $uri, $form->getPhpValues(), $form->getPhpFiles());

        $response = $this->client->getResponse();
        $location = $response->headers->get('Location');
        $statusCode = $response->getStatusCode();

        if ($statusCode !== 303 && $statusCode !== 302) {
            // If no redirect, check for form errors
            $this->fail('Form did not redirect. Content: ' . $response->getContent());
        }

        $this->client->followRedirect();

        // Check for flash messages in the redirected page
        $crawler = $this->client->getCrawler();
        if ($crawler->filter('.alert-danger')->count() > 0) {
            $this->fail('Redirected with error: ' . $crawler->filter('.alert-danger')->text());
        }
        if ($crawler->filter('.alert-error')->count() > 0) {
            $this->fail('Redirected with error: ' . $crawler->filter('.alert-error')->text());
        }

        $this->entityManager->clear();
        $reservation = $this->entityManager->getRepository(Reservation::class)->findOneBy([
            'vip' => $vip,
            'hebergement' => $hebergement
        ]);

        $this->assertNotNull($reservation, 'Reservation was not found in DB. StatusCode was: ' . $statusCode . ', Location: ' . $location);
    }

    public function testDeleteReservation(): void
    {
        $staff = $this->createStaff();
        $vip = $this->createVip();
        $hebergement = $this->createHebergement();

        $reservation = new Reservation();
        $reservation->setVip($vip);
        $reservation->setHebergement($hebergement);
        $reservation->setJourDebut(1);
        $reservation->setJourFin(2);
        $reservation->setNombrePersonne(1);

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        $this->client->loginUser($staff);

        $this->client->request('GET', '/reservation/' . $reservation->getId());
        $this->assertResponseIsSuccessful();

        $this->client->submitForm('Supprimer');

        $this->assertResponseRedirects('/reservation');

        $this->entityManager->clear();
        $deletedReservation = $this->entityManager->getRepository(Reservation::class)->find($reservation->getId());
        $this->assertNull($deletedReservation);
    }

    public function testDoubleBookingPrevention(): void
    {
        $staff = $this->createStaff();
        $vip1 = $this->createVip();
        $vip2 = $this->createVip();
        $hebergement = $this->createHebergement(); // Default capacity 10 for day 1

        $this->client->loginUser($staff);

        // First reservation: 6 people (Capacity 6/10)
        $crawler = $this->client->request('GET', '/reservation/new', ['hebergement' => $hebergement->getId()]);
        $form = $crawler->selectButton('Confirmer la réservation')->form([
            'reservation[vip]' => $vip1->getId(),
            'reservation[jour_debut]' => 1,
            'reservation[jour_fin]' => 1,
            'reservation[nombre_personne]' => 6,
        ]);
        $this->client->submit($form, [], ['hebergement' => $hebergement->getId()]);
        $this->assertResponseRedirects('/hebergement');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-success');

        // Attempt second reservation: 5 people (Total 11/10, should fail)
        $crawler = $this->client->request('GET', '/reservation/new', ['hebergement' => $hebergement->getId()]);
        $form = $crawler->selectButton('Confirmer la réservation')->form([
            'reservation[vip]' => $vip2->getId(),
            'reservation[jour_debut]' => 1,
            'reservation[jour_fin]' => 1,
            'reservation[nombre_personne]' => 5,
        ]);
        $this->client->submit($form, [], ['hebergement' => $hebergement->getId()]);

        // Should NOT redirect
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.alert-danger');
        $this->assertSelectorTextContains('.alert-danger', "L'hébergement n'a pas assez de places pour ces dates.");

        // Verify only one reservation exists
        $this->entityManager->clear();
        $reservations = $this->entityManager->getRepository(Reservation::class)->findBy(['hebergement' => $hebergement]);
        $this->assertCount(1, $reservations);
    }
    public function testReservationFromShowPage(): void
    {
        $staff = $this->createStaff();
        $vip = $this->createVip();
        $hebergement = $this->createHebergement();

        $this->client->loginUser($staff);

        // 1. Visit Show Page
        $crawler = $this->client->request('GET', '/hebergement/' . $hebergement->getId());
        $this->assertResponseIsSuccessful();

        // 2. Click Reserve (link with redirect_to=show)
        $link = $crawler->selectLink('Réserver cet hébergement')->link();
        $this->assertStringContainsString('redirect_to=show', $link->getUri());
        $this->assertStringContainsString('hebergement=' . $hebergement->getId(), $link->getUri());

        $crawler = $this->client->click($link);
        $this->assertResponseIsSuccessful();

        // 3. Submit Form
        $form = $crawler->selectButton('Confirmer la réservation')->form([
            'reservation[vip]' => $vip->getId(),
            'reservation[jour_debut]' => 1,
            'reservation[jour_fin]' => 2,
            'reservation[nombre_personne]' => 1,
        ]);

        // Ensure the form action retains the query parameters
        $action = $form->getUri();
        $this->assertStringContainsString('hebergement=' . $hebergement->getId(), $action, 'Form action lost hebergement param');
        $this->assertStringContainsString('redirect_to=show', $action, 'Form action lost redirect_to param');

        $this->client->submit($form);

        // 4. Expect Redirect back to Show Page
        $this->assertResponseRedirects('/hebergement/' . $hebergement->getId());

        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-success');
    }

    public function testReservationErrorRedirectsToShow(): void
    {
        $staff = $this->createStaff();
        $vip = $this->createVip();
        $hebergement = $this->createHebergement(); // Capacity 10

        $this->client->loginUser($staff);

        // 1. Visit Show Page
        $crawler = $this->client->request('GET', '/hebergement/' . $hebergement->getId());

        // 2. Click Reserve
        $link = $crawler->selectLink('Réserver cet hébergement')->link();
        $crawler = $this->client->click($link);

        // 3. Submit Form with OVER CAPACITY (11 people)
        $form = $crawler->selectButton('Confirmer la réservation')->form([
            'reservation[vip]' => $vip->getId(),
            'reservation[jour_debut]' => 1,
            'reservation[jour_fin]' => 1,
            'reservation[nombre_personne]' => 11, // Limit is 10
        ]);

        $this->client->submit($form);

        // 4. Expect Redirect back to Show Page (because we came from there)
        // Currently this fails (it renders 200 OK)
        $this->assertResponseRedirects('/hebergement/' . $hebergement->getId());

        $this->client->followRedirect();
        // Check for error message
        $this->assertSelectorExists('.alert-danger');
    }
}
