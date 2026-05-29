<?php

namespace App\Controller;

use App\Entity\Hebergement;
use App\Entity\Place;
use App\Form\HebergementType;
use App\Repository\HebergementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/hebergement')]
final class HebergementController extends AbstractController
{
    #[Route(name: 'app_hebergement_index', methods: ['GET'])]
    public function index(HebergementRepository $hebergementRepository): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($this->isGranted('ROLE_STAFF_HEBERGEUR') || $this->isGranted('ROLE_STAFF_VIP')) {
            $hebergements = $hebergementRepository->findAll();
        } elseif ($this->isGranted('ROLE_HEBERGEUR')) {
            $hebergements = $hebergementRepository->findBy(['gerant' => $user]);
        } else {
            
            $hebergements = [];
        }

        return $this->render('hebergement/index.html.twig', [
            'hebergements' => $hebergements,
        ]);
    }

    #[Route('/new', name: 'app_hebergement_new', methods: ['GET', 'POST'])]
    #[IsGranted(new Expression('is_granted("ROLE_STAFF_HEBERGEUR") or is_granted("ROLE_STAFF_VIP") or is_granted("ROLE_HEBERGEUR")'))]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $hebergement = new Hebergement();

        
        for ($i = 1; $i <= 5; ++$i) {
            $place = new Place();
            $place->setNombreJour($i);
            $place->setNombrePlace(0); 
            $hebergement->addPlace($place);
        }

        $isStaff = $this->isGranted('ROLE_STAFF_HEBERGEUR') || $this->isGranted('ROLE_STAFF_VIP');

        $form = $this->createForm(HebergementType::class, $hebergement, [
            'display_gerant' => $isStaff,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$isStaff) {
                $hebergement->setGerant($this->getUser());
            }

            
            $entityManager->persist($hebergement);
            $entityManager->flush();

            $this->addFlash('success', 'Hébergement créé avec succès !');

            return $this->redirectToRoute('app_hebergement_index');
        }

        return $this->render('hebergement/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_hebergement_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Hebergement $hebergement, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('EDIT', $hebergement);

        $isStaff = $this->isGranted('ROLE_STAFF_HEBERGEUR') || $this->isGranted('ROLE_STAFF_VIP');
        $form = $this->createForm(HebergementType::class, $hebergement, [
            'display_gerant' => $isStaff,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $entityManager->flush();

            $this->addFlash('success', 'Hébergement mis à jour avec succès !');

            return $this->redirectToRoute('app_hebergement_index');
        }

        return $this->render('hebergement/edit.html.twig', [
            'form' => $form->createView(),
            'hebergement' => $hebergement,
        ]);
    }

    #[Route('/{id}', name: 'app_hebergement_show', methods: ['GET'])]
    public function show(Hebergement $hebergement): Response
    {
        $maxJour = $hebergement->getMaxJour();
        $attendance = [];

        for ($j = 1; $j <= $maxJour; $j++) {
            $attendance[$j] = [
                'total_places' => 0,
                'reserved_places' => 0,
                'vips' => []
            ];

            
            foreach ($hebergement->getPlaces() as $place) {
                if ($place->getNombreJour() === $j) {
                    $attendance[$j]['total_places'] = $place->getNombrePlace();
                    break;
                }
            }

            
            foreach ($hebergement->getReservations() as $reservation) {
                if ($j >= $reservation->getJourDebut() && $j <= $reservation->getJourFin()) {
                    $attendance[$j]['reserved_places'] += $reservation->getNombrePersonne();
                    $attendance[$j]['vips'][] = $reservation->getVip();
                }
            }
        }

        return $this->render('hebergement/show.html.twig', [
            'hebergement' => $hebergement,
            'attendance' => $attendance,
        ]);
    }

    #[Route('/{id}', name: 'app_hebergement_delete', methods: ['POST'])]
    public function delete(Request $request, Hebergement $hebergement, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('DELETE', $hebergement);

        if ($this->isCsrfTokenValid('delete' . $hebergement->getId(), $request->request->get('_token'))) {
            $entityManager->remove($hebergement);
            $entityManager->flush();
            $this->addFlash('success', 'Hébergement supprimé avec succès !');
        }

        return $this->redirectToRoute('app_hebergement_index');
    }
}
