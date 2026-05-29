<?php

namespace App\Controller;

use App\Entity\NiveauPriseEnCharge;
use App\Form\NiveauPriseEnChargeType;
use App\Repository\NiveauPriseEnChargeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/niveau-prise-en-charge')]
final class NiveauPriseEnChargeController extends AbstractController
{
    #[Route(name: 'app_niveau_prise_en_charge_index', methods: ['GET'])]
    public function index(NiveauPriseEnChargeRepository $niveauPriseEnChargeRepository): Response
    {
        return $this->render('niveau_prise_en_charge/index.html.twig', [
            'niveau_prise_en_charges' => $niveauPriseEnChargeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_niveau_prise_en_charge_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $niveauPriseEnCharge = new NiveauPriseEnCharge();
        $form = $this->createForm(NiveauPriseEnChargeType::class, $niveauPriseEnCharge);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($niveauPriseEnCharge);
            $entityManager->flush();

            return $this->redirectToRoute('app_niveau_prise_en_charge_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('niveau_prise_en_charge/new.html.twig', [
            'niveau_prise_en_charge' => $niveauPriseEnCharge,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_niveau_prise_en_charge_show', methods: ['GET'])]
    public function show(NiveauPriseEnCharge $niveauPriseEnCharge): Response
    {
        return $this->render('niveau_prise_en_charge/show.html.twig', [
            'niveau_prise_en_charge' => $niveauPriseEnCharge,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_niveau_prise_en_charge_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, NiveauPriseEnCharge $niveauPriseEnCharge, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(NiveauPriseEnChargeType::class, $niveauPriseEnCharge);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_niveau_prise_en_charge_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('niveau_prise_en_charge/edit.html.twig', [
            'niveau_prise_en_charge' => $niveauPriseEnCharge,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_niveau_prise_en_charge_delete', methods: ['POST'])]
    public function delete(Request $request, NiveauPriseEnCharge $niveauPriseEnCharge, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $niveauPriseEnCharge->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($niveauPriseEnCharge);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_niveau_prise_en_charge_index', [], Response::HTTP_SEE_OTHER);
    }
}
