<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reservation')]
final class ReservationController extends AbstractController
{
    #[Route(name: 'app_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, \App\Repository\HebergementRepository $hebergementRepository): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $hebergementId = $request->query->get('hebergement');
        $hebergement = $hebergementId ? $hebergementRepository->find($hebergementId) : null;

        if (!$hebergement) {
            $this->addFlash('error', 'Veuillez sélectionner un hébergement à réserver.');
            return $this->redirectToRoute('app_hebergement_index');
        }

        $reservation = new Reservation();
        $reservation->setHebergement($hebergement);

        $isStaff = $this->isGranted('ROLE_STAFF');

        $queryParams = ['hebergement' => $hebergement->getId()];
        if ($request->query->has('redirect_to')) {
            $queryParams['redirect_to'] = $request->query->get('redirect_to');
        }

        $form = $this->createForm(ReservationType::class, $reservation, [
            'is_staff' => $isStaff,
            'action' => $this->generateUrl('app_reservation_new', $queryParams),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$isStaff && !($user instanceof \App\Entity\Vip)) {
                $this->addFlash('error', 'Seuls les VIPs peuvent effectuer une réservation.');
                return $this->redirectToRoute('app_hebergement_index');
            }

            
            $reservationRepository = $entityManager->getRepository(Reservation::class);
            if (
                !$reservationRepository->isAvailable(
                    $hebergement,
                    $reservation->getJourDebut(),
                    $reservation->getJourFin(),
                    $reservation->getNombrePersonne()
                )
            ) {
                $this->addFlash('error', "L'hébergement n'a pas assez de places pour ces dates.");

                $redirectTo = $request->query->get('redirect_to');
                if ($redirectTo === 'show') {
                    return $this->redirectToRoute('app_hebergement_show', ['id' => $hebergement->getId()], Response::HTTP_SEE_OTHER);
                }

                return $this->render('reservation/new.html.twig', [
                    'reservation' => $reservation,
                    'form' => $form,
                    'hebergement' => $hebergement
                ]);
            }

            $entityManager->persist($reservation);
            $entityManager->flush();

            $this->addFlash('success', 'Réservation effectuée avec succès !');

            $redirectTo = $request->query->get('redirect_to');
            if ($redirectTo === 'show') {
                return $this->redirectToRoute('app_hebergement_show', ['id' => $hebergement->getId()], Response::HTTP_SEE_OTHER);
            }

            return $this->redirectToRoute('app_hebergement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('reservation/new.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
            'hebergement' => $hebergement
        ]);
    }

    #[Route('/{id}', name: 'app_reservation_show', methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        $isStaff = $this->isGranted('ROLE_STAFF');
        $form = $this->createForm(ReservationType::class, $reservation, [
            'is_staff' => $isStaff,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $reservationRepository = $entityManager->getRepository(Reservation::class);
            if (
                !$reservationRepository->isAvailable(
                    $reservation->getHebergement(),
                    $reservation->getJourDebut(),
                    $reservation->getJourFin(),
                    $reservation->getNombrePersonne(),
                    $reservation
                )
            ) {
                $this->addFlash('error', "L'hébergement n'a pas assez de places pour ces dates.");
                return $this->render('reservation/edit.html.twig', [
                    'reservation' => $reservation,
                    'form' => $form,
                ]);
            }

            $entityManager->flush();

            return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('reservation/edit.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($reservation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
    }
}
