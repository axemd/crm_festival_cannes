<?php

namespace App\Controller;

use App\Entity\Projection;
use App\Repository\FestivalConfigRepository;
use App\Repository\ProjectionRepository;
use App\Repository\SeanceRepository;
use App\Repository\SelectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class PlanningController extends AbstractController
{
    #[Route('/planning', name: 'app_planning')]
    public function index(
        ProjectionRepository $projectionRepository,
        SelectionRepository $selectionRepository,
        SeanceRepository $seanceRepository,
        FestivalConfigRepository $festivalConfigRepository
    ): Response {
        $festivalConfig = $festivalConfigRepository->getFestivalDates();


        $dateDebut = $festivalConfig?->getDateDebut() ?? new \DateTime('2026-02-14');
        $dateFin = $festivalConfig?->getDateFin() ?? new \DateTime('2026-02-25');


        $dateFinPlusUn = (clone $dateFin)->modify('+1 day');

        return $this->render('planning/index.html.twig', [
            'projections' => $projectionRepository->findAll(),
            'selections' => $selectionRepository->findAll(),
            'seances' => $seanceRepository->findAll(),
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'dateFinPlusUn' => $dateFinPlusUn,
        ]);
    }

    #[Route('/planning/events', name: 'app_planning_events')]
    public function events(ProjectionRepository $projectionRepository, TranslatorInterface $translator): JsonResponse
    {
        $projections = $projectionRepository->findAll();
        $events = [];

        foreach ($projections as $projection) {
            $seance = $projection->getSeance();
            $film = $seance?->getFilm();
            $salle = $seance?->getSalle();
            $realisateur = $film?->getRealisateur();
            $selection = $film?->getSelection();

            $realisateurNom = '';
            if ($realisateur) {
                $realisateurNom = $realisateur->getPrenom().' '.$realisateur->getNom();
            }

            $events[] = [
                'id' => $projection->getId(),
                'title' => $film?->getTitre() ?? $translator->trans('Film TBA'),
                'start' => $projection->getDebut()->format('Y-m-d\TH:i:s'),
                'end' => $projection->getFin()->format('Y-m-d\TH:i:s'),
                'extendedProps' => [
                    'salle' => $salle?->getNom() ?? $translator->trans('TBA'),
                    'synopsis' => $film?->getSynopsis() ?? '',
                    'realisateur' => $realisateurNom ?: $translator->trans('Non spécifié'),
                    'selectionId' => $selection?->getId(),
                    'selectionLibelle' => $selection?->getLibelle() ?? $translator->trans('Non classé'),
                ],
            ];
        }

        return new JsonResponse($events);
    }

    #[Route('/planning/projection/validate', name: 'app_planning_projection_validate', methods: ['POST'])]
    public function validateProjection(Request $request, ProjectionRepository $projectionRepository, SeanceRepository $seanceRepository, TranslatorInterface $translator): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $seanceId = $data['seanceId'] ?? null;
        $start = $data['start'] ?? null;
        $end = $data['end'] ?? null;

        if (!$seanceId || !$start || !$end) {
            return new JsonResponse(['success' => false, 'error' => 'Données manquantes'], 400);
        }

        $seance = $seanceRepository->find($seanceId);
        if (!$seance) {
            return new JsonResponse(['success' => false, 'error' => 'Séance introuvable'], 404);
        }

        $debut = new \DateTime($start);
        $fin = new \DateTime($end);


        $overlapping = $projectionRepository->findOverlappingProjections($debut, $fin);

        $conflicts = [];
        $sameSelectionConflicts = [];
        $sameSalleConflicts = [];

        if (count($overlapping) > 0) {
            $currentSelection = $seance->getFilm()->getSelection();
            $currentSalle = $seance->getSalle();

            foreach ($overlapping as $existingProjection) {
                $existingSeance = $existingProjection->getSeance();
                $existingFilm = $existingSeance->getFilm();
                $existingSelection = $existingFilm->getSelection();
                $existingSalle = $existingSeance->getSalle();

                $isSameSelection = $currentSelection && $existingSelection && $currentSelection->getId() === $existingSelection->getId();
                $isSameSalle = $currentSalle && $existingSalle && $currentSalle->getId() === $existingSalle->getId();

                $conflict = [
                    'film' => $existingFilm->getTitre(),
                    'salle' => $existingSalle->getNom(),
                    'debut' => $existingProjection->getDebut()->format('H:i'),
                    'fin' => $existingProjection->getFin()->format('H:i'),
                    'selection' => $existingSelection?->getLibelle() ?? $translator->trans('Non classé'),
                    'isSameSelection' => $isSameSelection,
                    'isSameSalle' => $isSameSalle
                ];

                $conflicts[] = $conflict;

                if ($isSameSelection) {
                    $sameSelectionConflicts[] = $conflict;
                }

                if ($isSameSalle) {
                    $sameSalleConflicts[] = $conflict;
                }
            }
        }

        return new JsonResponse([
            'success' => true,
            'hasConflicts' => count($conflicts) > 0,
            'hasSameSelectionConflicts' => count($sameSelectionConflicts) > 0,
            'hasSameSalleConflicts' => count($sameSalleConflicts) > 0,
            'conflicts' => $conflicts,
            'sameSelectionConflicts' => $sameSelectionConflicts,
            'sameSalleConflicts' => $sameSalleConflicts,
            'seance' => [
                'film' => $seance->getFilm()->getTitre(),
                'salle' => $seance->getSalle()->getNom(),
                'selection' => $seance->getFilm()->getSelection()?->getLibelle() ?? $translator->trans('Non classé'),
                'debut' => $debut->format('H:i'),
                'fin' => $fin->format('H:i'),
                'date' => $debut->format('d/m/Y')
            ]
        ]);
    }

    #[Route('/planning/projection/create', name: 'app_planning_projection_create', methods: ['POST'])]
    public function createProjection(Request $request, EntityManagerInterface $entityManager, SeanceRepository $seanceRepository, ProjectionRepository $projectionRepository): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $seanceId = $data['seanceId'] ?? null;
        $start = $data['start'] ?? null;
        $end = $data['end'] ?? null;

        if (!$seanceId || !$start || !$end) {
            return new JsonResponse(['success' => false, 'error' => 'Données manquantes'], 400);
        }

        $seance = $seanceRepository->find($seanceId);
        if (!$seance) {
            return new JsonResponse(['success' => false, 'error' => 'Séance introuvable'], 404);
        }

        $debut = new \DateTime($start);
        $fin = new \DateTime($end);


        $overlapping = $projectionRepository->findOverlappingProjections($debut, $fin);

        if (count($overlapping) > 0) {
            $currentSelection = $seance->getFilm()->getSelection();
            $currentSalle = $seance->getSalle();

            foreach ($overlapping as $existingProjection) {
                $existingSeance = $existingProjection->getSeance();
                $existingSelection = $existingSeance->getFilm()->getSelection();
                $existingSalle = $existingSeance->getSalle();


                if ($currentSelection && $existingSelection && $currentSelection->getId() === $existingSelection->getId()) {
                    return new JsonResponse([
                        'success' => false,
                        'error' => 'Une projection de la même sélection existe déjà pour cette période'
                    ], 409);
                }


                if ($currentSalle && $existingSalle && $currentSalle->getId() === $existingSalle->getId()) {
                    return new JsonResponse([
                        'success' => false,
                        'error' => 'La salle est déjà occupée pour cette période'
                    ], 409);
                }
            }
        }

        $projection = new Projection();
        $projection->setSeance($seance);
        $projection->setDebut($debut);
        $projection->setFin($fin);

        $entityManager->persist($projection);
        $entityManager->flush();

        $film = $seance->getFilm();
        $salle = $seance->getSalle();

        return new JsonResponse([
            'success' => true,
            'projection' => [
                'id' => $projection->getId(),
                'title' => $film?->getTitre() ?? 'Film TBA',
                'start' => $projection->getDebut()->format('Y-m-d\TH:i:s'),
                'end' => $projection->getFin()->format('Y-m-d\TH:i:s'),
                'extendedProps' => [
                    'salle' => $salle?->getNom() ?? 'TBA',
                    'synopsis' => $film?->getSynopsis() ?? '',
                    'realisateur' => $film?->getRealisateur() ? $film->getRealisateur()->getPrenom().' '.$film->getRealisateur()->getNom() : 'Non spécifié',
                    'selectionId' => $film?->getSelection()?->getId(),
                    'selectionLibelle' => $film?->getSelection()?->getLibelle() ?? 'Non classé',
                ],
            ],
        ]);
    }

    #[Route('/planning/projection/{id}/delete', name: 'app_planning_projection_delete', methods: ['DELETE'])]
    public function deleteProjection(Projection $projection, EntityManagerInterface $entityManager): JsonResponse
    {
        $entityManager->remove($projection);
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/planning/projection/{id}/move', name: 'app_planning_projection_move', methods: ['POST'])]
    public function moveProjection(Projection $projection, Request $request, EntityManagerInterface $entityManager, ProjectionRepository $projectionRepository): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $start = $data['start'] ?? null;
        $end = $data['end'] ?? null;

        if (!$start || !$end) {
            return new JsonResponse(['success' => false, 'error' => 'Données manquantes'], 400);
        }

        $debut = new \DateTime($start);
        $fin = new \DateTime($end);


        $overlapping = $projectionRepository->findOverlappingProjections($debut, $fin, $projection->getId());
        if (count($overlapping) > 0) {
            return new JsonResponse(['success' => false, 'error' => 'Une projection existe déjà pour cette période'], 409);
        }

        $projection->setDebut($debut);
        $projection->setFin($fin);

        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }
}
