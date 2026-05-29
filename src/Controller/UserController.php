<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use App\Entity\Vip;

use App\Repository\UserRepository;
use App\Repository\VipRepository;
use App\Service\UserManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\ExpressionLanguage\Expression;

#[Route('/user')]
final class UserController extends AbstractController
{
    private $userManager;

    public function __construct(UserManager $userManager)
    {
        $this->userManager = $userManager;
    }

    #[Route(name: 'app_user_index', methods: ['GET'])]
    #[IsGranted('ROLE_STAFF_VIP')]
    public function index(UserRepository $userRepository, VipRepository $vipRepository): Response
    {
        return $this->render('user/index.html.twig', [
            'staffVip' => $userRepository->findStaffVipOnly(),
            'staffHebergeur' => $userRepository->findStaffHebergeurOnly(),
            'hebergeurs' => $userRepository->findHebergeursOnly(),
            'vips' => $vipRepository->findAll(),
        ]);
    }

    #[Route('/new-staff-vip', name: 'app_user_new_staff_vip', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STAFF_VIP')]
    public function newStaffVip(Request $request): Response
    {
        $user = new User();
        $user->setRoles(['ROLE_STAFF_VIP']);
        return $this->processUserForm($request, $user, 'Ajouter Staff VIP', true);
    }

    #[Route('/new-staff-hebergeur', name: 'app_user_new_staff_hebergeur', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STAFF_VIP')]
    public function newStaffHebergeur(Request $request): Response
    {
        $user = new User();
        $user->setRoles(['ROLE_STAFF_HEBERGEUR']);
        return $this->processUserForm($request, $user, 'Ajouter Staff Hébergeur', true);
    }

    #[Route('/new-hebergeur', name: 'app_user_new_hebergeur', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STAFF_VIP')]
    public function newHebergeur(Request $request): Response
    {
        $user = new User();
        $user->setRoles(['ROLE_HEBERGEUR']);
        return $this->processUserForm($request, $user, 'Ajouter Hébergeur', true);
    }

    #[Route('/new-vip', name: 'app_user_new_vip', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STAFF_VIP')]
    public function newVip(Request $request): Response
    {
        $vip = new Vip();
        $vip->setRoles(['ROLE_VIP']);
        return $this->processUserForm($request, $vip, 'Ajouter VIP', true);
    }
    #[Route('/{id}', name: 'app_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render('user/show.html.twig', [
            'user' => $user,
        ]);
    }


    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user): Response
    {
        
        if ($this->getUser() !== $user && !$this->isGranted('ROLE_STAFF_VIP')) {
            throw $this->createAccessDeniedException('Accès refusé. Seul le Staff VIP peut modifier les utilisateurs.');
        }

        return $this->processUserForm($request, $user, $user instanceof Vip ? 'Modifier VIP' : 'Modifier Utilisateur', false);
    }

    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    #[IsGranted('ROLE_STAFF_VIP')]
    public function delete(Request $request, User $user): Response
    {
        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $this->userManager->deleteUser($user);
        }

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }

    private function processUserForm(Request $request, User $user, string $pageTitle, bool $isNew): Response
    {
        $form = $this->createForm(UserType::class, $user, [
            'is_new' => $isNew,
            'lock_role' => true,
            'is_staff' => $this->isGranted('ROLE_STAFF_VIP'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->userManager->saveUser(
                $user,
                $form->get('password')->getData(),
                $form->get('photoFile')->getData()
            );

            
            if ($user === $this->getUser()) {
                return $this->redirectToRoute('app_profile_index');
            }

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/new.html.twig', [
            'user' => $user,
            'form' => $form,
            'page_title' => $pageTitle,
        ]);
    }


}