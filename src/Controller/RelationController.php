<?php

namespace App\Controller;

use App\Entity\Relation;
use App\Form\RelationType;
use App\Repository\RelationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/relation')]
final class RelationController extends AbstractController
{
    #[Route(name: 'app_relation_index', methods: ['GET'])]
    public function index(RelationRepository $relationRepository): Response
    {
        return $this->render('relation/index.html.twig', [
            'relations' => $relationRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_relation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $relation = new Relation();
        $form = $this->createForm(RelationType::class, $relation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($relation);
            $entityManager->flush();

            return $this->redirectToRoute('app_relation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('relation/new.html.twig', [
            'relation' => $relation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_relation_show', methods: ['GET'])]
    public function show(Relation $relation): Response
    {
        return $this->render('relation/show.html.twig', [
            'relation' => $relation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_relation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Relation $relation, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(RelationType::class, $relation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_relation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('relation/edit.html.twig', [
            'relation' => $relation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_relation_delete', methods: ['POST'])]
    public function delete(Request $request, Relation $relation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$relation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($relation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_relation_index', [], Response::HTTP_SEE_OTHER);
    }
}
