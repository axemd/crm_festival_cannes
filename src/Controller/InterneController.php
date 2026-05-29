<?php

namespace App\Controller;

use App\Entity\FestivalConfig;
use App\Form\FestivalConfigType;
use App\Repository\FestivalConfigRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/interne')]
#[IsGranted('ROLE_STAFF')]
class InterneController extends AbstractController
{
    #[Route('', name: 'app_interne_index')]
    public function index(
        Request $request,
        FestivalConfigRepository $festivalConfigRepository,
        EntityManagerInterface $entityManager
    ): Response {
        
        $config = $festivalConfigRepository->getFestivalDates();

        if (!$config) {
            $config = new FestivalConfig();
            $config->setCle('festival_dates');
            
            $config->setDateDebut(new \DateTime('2026-02-14'));
            $config->setDateFin(new \DateTime('2026-02-25'));
        }

        $form = $this->createForm(FestivalConfigType::class, $config);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($config);
            $entityManager->flush();

            $this->addFlash('success', 'Les dates du festival ont été mises à jour avec succès.');

            return $this->redirectToRoute('app_interne_index');
        }

        return $this->render('interne/index.html.twig', [
            'form' => $form,
            'config' => $config,
        ]);
    }
}

