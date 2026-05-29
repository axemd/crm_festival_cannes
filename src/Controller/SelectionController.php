<?php

namespace App\Controller;

use App\Entity\Selection;
use App\Form\SelectionType;
use App\Repository\SelectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/selection')]
final class SelectionController extends AbstractController
{
    #[Route(name: 'app_selection_index', methods: ['GET'])]
    public function index(SelectionRepository $selectionRepository): Response
    {
        return $this->render('selection/index.html.twig', [
            'selections' => $selectionRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_selection_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $selection = new Selection();
        $form = $this->createForm(SelectionType::class, $selection);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($selection);
            $entityManager->flush();

            return $this->redirectToRoute('app_selection_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('selection/new.html.twig', [
            'selection' => $selection,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_selection_show', methods: ['GET'])]
    public function show(Selection $selection): Response
    {
        return $this->render('selection/show.html.twig', [
            'selection' => $selection,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_selection_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Selection $selection, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SelectionType::class, $selection);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_selection_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('selection/edit.html.twig', [
            'selection' => $selection,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_selection_delete', methods: ['POST'])]
    public function delete(Request $request, Selection $selection, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$selection->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($selection);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_selection_index', [], Response::HTTP_SEE_OTHER);
    }
}
