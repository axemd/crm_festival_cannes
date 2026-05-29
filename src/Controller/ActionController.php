<?php

namespace App\Controller;

use App\Entity\Action;
use App\Entity\Echange;
use App\Entity\Relation;
use App\Entity\User;
use App\Entity\Vip;
use App\Form\ActionType;
use App\Repository\ActionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/action')]
#[IsGranted('ROLE_USER')]
final class ActionController extends AbstractController
{
    #[Route(name: 'app_action_index', methods: ['GET'])]
    public function index(ActionRepository $actionRepository): Response
    {
        
        $currentUser = $this->getUser();
        $actions = $actionRepository->findAll();

        $actionsVip = array_filter($actions, fn($a) => $a->getType() === Action::TYPE_VIP);
        $actionsHeb = array_filter($actions, fn($a) => $a->getType() === Action::TYPE_HEBERGEMENT);

        
        $isAdmin = in_array('ROLE_ADMIN', $currentUser->getRoles()) || in_array('ROLE_SUPER_ADMIN', $currentUser->getRoles());
        $isStaffVip = in_array('ROLE_STAFF_VIP', $currentUser->getRoles());
        $isStaffHeb = in_array('ROLE_STAFF_HEBERGEUR', $currentUser->getRoles());

        if (!$isAdmin) {
            $isHeb = in_array('ROLE_HEBERGEUR', $currentUser->getRoles());
            if ($isStaffVip) {
                $actionsHeb = [];
            } elseif ($isStaffHeb || $isHeb) {
                $actionsVip = [];
            } else {
                $actionsVip = [];
                $actionsHeb = [];
            }
        }

        return $this->render('action/index.html.twig', [
            'actions_vip' => $actionsVip,
            'actions_hebergement' => $actionsHeb,
            'actions_other' => $isAdmin ? array_filter($actions, fn($a) => $a->getType() === null) : [],
        ]);
    }

    #[Route('/new', name: 'app_action_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $action = new Action();

        
        $currentUser = $this->getUser();
        if (in_array('ROLE_STAFF_VIP', $currentUser->getRoles())) {
            $action->setType(Action::TYPE_VIP);
        } elseif (in_array('ROLE_STAFF_HEBERGEUR', $currentUser->getRoles())) {
            $action->setType(Action::TYPE_HEBERGEMENT);
        }
        $action->setStaff($currentUser);

        $form = $this->createForm(ActionType::class, $action);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $entityManager->persist($action);
            $entityManager->flush();

            return $this->redirectToRoute('app_action_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('action/new.html.twig', [
            'action' => $action,
            'form' => $form,
        ]);
    }

    #[Route('/create-in-discussion', name: 'app_action_create_in_discussion', methods: ['POST'])]
    public function createInDiscussion(Request $request, EntityManagerInterface $entityManager): Response
    {
        $contactId = $request->request->get('contactId');
        $contenu = $request->request->get('contenu');

        if (!$contactId || !$contenu) {
            return $this->redirectToRoute('app_echange_index', ['contactId' => $contactId]);
        }

        $contact = $entityManager->getRepository(User::class)->find($contactId);
        if (!$contact) {
            return $this->redirectToRoute('app_echange_index');
        }

        $action = new Action();
        $action->setContenu($contenu);

        
        $currentUser = $this->getUser();

        
        if ($contact->isVip()) {
            
            $action->setVip($contact);
        } else {
            
            
            
            $action->setVip($entityManager->getRepository(Vip::class)->findOneBy([]));
        }

        $action->setStaff($currentUser);

        
        if (in_array('ROLE_STAFF_VIP', $currentUser->getRoles())) {
            $action->setType(Action::TYPE_VIP);
        } elseif (in_array('ROLE_STAFF_HEBERGEUR', $currentUser->getRoles())) {
            $action->setType(Action::TYPE_HEBERGEMENT);
        } elseif ($contact->isVip()) {
            $action->setType(Action::TYPE_VIP);
        } elseif (in_array('ROLE_HEBERGEUR', $contact->getRoles())) {
            $action->setType(Action::TYPE_HEBERGEMENT);
        }

        $action->setEffectuee(false);

        $entityManager->persist($action);
        $entityManager->flush();

        return $this->redirectToRoute('app_echange_index', [
            'contactId' => $contactId,
            'actionsOpen' => 1,
            '_fragment' => 'chat-bottom'
        ]);
    }

    #[Route('/{id}/toggle', name: 'app_action_toggle', methods: ['POST'])]
    public function toggle(Action $action, Request $request, EntityManagerInterface $entityManager): Response
    {
        $action->setEffectuee(!$action->isEffectuee());
        $entityManager->flush();

        $from = $request->query->get('from');
        if ($from === 'echange') {
            return $this->redirectToRoute('app_echange_index', [
                'contactId' => $request->request->get('contactId'),
                'actionsOpen' => 1
            ]);
        }

        return $this->redirectToRoute('app_action_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/edit', name: 'app_action_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Action $action, EntityManagerInterface $entityManager): Response
    {
        $from = $request->query->get('from');
        $contactId = $request->query->get('contactId');

        $form = $this->createForm(ActionType::class, $action);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            if ($from === 'echange' && $contactId) {
                return $this->redirectToRoute('app_echange_index', [
                    'contactId' => $contactId,
                    'actionsOpen' => 1
                ], Response::HTTP_SEE_OTHER);
            }

            return $this->redirectToRoute('app_action_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('action/edit.html.twig', [
            'action' => $action,
            'form' => $form,
            'from' => $from,
            'contactId' => $contactId,
        ]);
    }

    #[Route('/{id}', name: 'app_action_delete', methods: ['POST'])]
    public function delete(Request $request, Action $action, EntityManagerInterface $entityManager): Response
    {
        $from = $request->query->get('from');
        $contactId = $request->query->get('contactId');

        if ($this->isCsrfTokenValid('delete' . $action->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($action);
            $entityManager->flush();
        }

        if ($from === 'echange' && $contactId) {
            return $this->redirectToRoute('app_echange_index', [
                'contactId' => $contactId,
                'actionsOpen' => 1
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('app_action_index', [], Response::HTTP_SEE_OTHER);
    }
}
