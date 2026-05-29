<?php

namespace App\Controller;

use App\Entity\Echange;
use App\Entity\User;
use App\Form\EchangeType;

use App\Repository\EchangeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/echange')]
final class EchangeController extends AbstractController
{
    #[Route('/', name: 'app_echange_index', methods: ['GET'])]
    public function index(
        Request $request,
        EchangeRepository $echangeRepository,
        EntityManagerInterface $entityManager,
        \App\Repository\ActionRepository $actionRepository
    ): Response {
        $contactId = $request->query->get('contactId');
        
        $user = $this->getUser();

        
        $allEchanges = array_merge(
            $user->getEchangesEnvoyes()->toArray(),
            $user->getEchangesRecus()->toArray()
        );

        
        $discussions = [];
        foreach ($allEchanges as $echange) {
            $interlocuteur = $echange->getExpediteur() === $user ? $echange->getDestinataire() : $echange->getExpediteur();
            if (!$interlocuteur) {
                continue;
            }

            $id = $interlocuteur->getId();
            if (!isset($discussions[$id])) {
                $discussions[$id] = [
                    'contact' => $interlocuteur,
                    'lastMessage' => $echange,
                ];
            } else {
                $currentLast = $discussions[$id]['lastMessage'];
                if (
                    $echange->getDate() > $currentLast->getDate() ||
                    ($echange->getDate() == $currentLast->getDate() && $echange->getId() > $currentLast->getId())
                ) {
                    $discussions[$id]['lastMessage'] = $echange;
                }
            }
        }

        
        uasort($discussions, fn($a, $b) => $b['lastMessage']->getDate() <=> $a['lastMessage']->getDate());

        $thread = [];
        $actions = [];
        $selectedContact = null;
        if ($contactId) {
            $selectedContact = $entityManager->getRepository(User::class)->find($contactId);
            if ($selectedContact) {
                
                $thread = $echangeRepository->findThread($user, $selectedContact);

                
                if ($selectedContact->isVip()) {
                    $actions = $actionRepository->findDiscussionActions($user, $selectedContact);
                }
            }
        }

        return $this->render('echange/index.html.twig', [
            'discussions' => $discussions,
            'thread' => $thread,
            'selectedContact' => $selectedContact,
            'actions' => $actions,
        ]);
    }

    #[Route('/new', name: 'app_echange_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $echange = new Echange();

        
        $echange->setExpediteur($this->getUser());

        $form = $this->createForm(EchangeType::class, $echange, [
            'user' => $this->getUser(),
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $echange->setExpediteur($this->getUser());


            $entityManager->persist($echange);
            $entityManager->flush();

            return $this->redirectToRoute('app_echange_index', [
                'contactId' => $echange->getDestinataire()->getId(),
                '_fragment' => 'chat-bottom'
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->render('echange/new.html.twig', [
            'echange' => $echange,
            'form' => $form,
        ]);
    }



    #[Route('/send', name: 'app_echange_send', methods: ['POST'])]
    public function send(Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('message_send', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        $destinataireId = $request->request->get('destinataire_id');
        $contenu = $request->request->get('contenu');

        if (!$destinataireId || !$contenu) {
            return $this->redirectToRoute('app_echange_index');
        }

        $destinataire = $entityManager->getRepository(User::class)->find($destinataireId);
        if (!$destinataire) {
            return $this->redirectToRoute('app_echange_index');
        }

        $echange = new Echange();
        $echange->setExpediteur($this->getUser());
        $echange->setDestinataire($destinataire);
        $echange->setContenu($contenu);
        $echange->setDate(new \DateTime());

        $entityManager->persist($echange);
        $entityManager->flush();

        return $this->redirectToRoute('app_echange_index', [
            'contactId' => $destinataireId,
            '_fragment' => 'chat-bottom'
        ]);
    }
}
