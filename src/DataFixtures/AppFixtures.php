<?php

namespace App\DataFixtures;

use App\Domain\Film\Entity\Film;
use App\Entity\Action;
use App\Entity\Casting;
use App\Entity\FestivalConfig;
use App\Entity\Projection;
use App\Entity\Echange;
use App\Entity\Hebergement;
use App\Entity\Jury;
use App\Entity\NiveauPriseEnCharge;
use App\Entity\Place;
use App\Entity\Relation;
use App\Entity\Reservation;
use App\Entity\Salle;
use App\Entity\Seance;
use App\Entity\Selection;
use App\Entity\Service;
use App\Entity\TypeHebergement;
use App\Entity\User;
use App\Entity\Vip;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Faker\Factory;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        
        $festivalConfig = new FestivalConfig();
        $festivalConfig->setCle('festival_dates');
        $festivalConfig->setDateDebut(new \DateTime('2026-05-12'));
        $festivalConfig->setDateFin(new \DateTime('2026-05-23'));
        $manager->persist($festivalConfig);

        
        $users = [];
        $staffUsers = [];
        $hebergeurUsers = [];
        $adminLogins = [
            'staff.vip',
            'staff.hebergeur',
            'hebergeur',
        ];

        foreach ($adminLogins as $login) {
            $user = new User();
            $user->setLogin($login);
            $user->setPassword($this->passwordHasher->hashPassword($user, $login));
            $user->setPrenom($faker->firstName());
            $user->setNom($faker->lastName());

            if (str_starts_with($login, 'staff.vip')) {
                $user->setRoles(['ROLE_STAFF_VIP']);
                $staffUsers[] = $user;
            } elseif (str_starts_with($login, 'staff.hebergeur')) {
                $user->setRoles(['ROLE_STAFF_HEBERGEUR']);
                $staffUsers[] = $user;
            } elseif (str_starts_with($login, 'hebergeur')) {
                $user->setRoles(['ROLE_HEBERGEUR']);
                $hebergeurUsers[] = $user;
            }

            $manager->persist($user);
            $users[] = $user;
        }

        
        $niveaux = [];
        $niveauxData = ['Standard', 'Premium', 'VIP', 'Excellence'];

        foreach ($niveauxData as $libelle) {
            $niveau = new NiveauPriseEnCharge();
            $niveau->setLibelle($libelle);
            $manager->persist($niveau);
            $niveaux[] = $niveau;
        }

        
        $vips = [];
        $vipsData = [
            ['prenom' => 'Martin', 'nom' => 'Scorsese', 'fonction' => 'Réalisateur', 'nationalite' => 'Américaine', 'coef' => 5],
            ['prenom' => 'Quentin', 'nom' => 'Tarantino', 'fonction' => 'Réalisateur', 'nationalite' => 'Américaine', 'coef' => 5],
            ['prenom' => 'Christopher', 'nom' => 'Nolan', 'fonction' => 'Réalisateur', 'nationalite' => 'Britannique', 'coef' => 5],
            ['prenom' => 'Denis', 'nom' => 'Villeneuve', 'fonction' => 'Réalisateur', 'nationalite' => 'Canadienne', 'coef' => 4],
            ['prenom' => 'Leonardo', 'nom' => 'DiCaprio', 'fonction' => 'Acteur', 'nationalite' => 'Américaine', 'coef' => 5],
            ['prenom' => 'Brad', 'nom' => 'Pitt', 'fonction' => 'Acteur', 'nationalite' => 'Américaine', 'coef' => 4],
            ['prenom' => 'Marion', 'nom' => 'Cotillard', 'fonction' => 'Actrice', 'nationalite' => 'Française', 'coef' => 4],
            ['prenom' => 'Timothée', 'nom' => 'Chalamet', 'fonction' => 'Acteur', 'nationalite' => 'Américaine', 'coef' => 4],
            ['prenom' => 'Emma', 'nom' => 'Stone', 'fonction' => 'Actrice', 'nationalite' => 'Américaine', 'coef' => 4],
            ['prenom' => 'Ryan', 'nom' => 'Gosling', 'fonction' => 'Acteur', 'nationalite' => 'Canadienne', 'coef' => 4],
        ];

        foreach ($vipsData as $index => $data) {
            $vip = new Vip();
            $vip->setPrenom($data['prenom']);
            $vip->setNom($data['nom']);
            $vip->setFonction($data['fonction']);
            $vip->setNationalite($data['nationalite']);
            $vip->setCoefficientImportance($data['coef']);
            
            $vip->setNiveauPriseEnCharge($niveaux[array_rand($niveaux)]);

            
            $login = strtolower($data['prenom'] . '.' . $data['nom']);

            $vip->setLogin($login);
            $vip->setPassword($this->passwordHasher->hashPassword($vip, $login));
            $vip->setRoles(['ROLE_VIP']);

            $manager->persist($vip);
            $vips[] = $vip;
        }

        
        $jurys = [];
        $jurysData = ['Jury Principal', 'Jury Œcuménique', 'Jury de la Caméra d\'Or', 'Jury Jeune'];

        foreach ($jurysData as $nom) {
            $jury = new Jury();
            $jury->setNom($nom);
            $manager->persist($jury);
            $jurys[] = $jury;
        }

        
        $selections = [];
        $selectionsData = ['Compétition officielle', 'Un Certain Regard', 'Quinzaine des réalisateurs', 'Séances de minuit'];

        foreach ($selectionsData as $index => $libelle) {
            $selection = new Selection();
            $selection->setLibelle($libelle);
            $selection->setJury($jurys[$index % count($jurys)]); 
            $manager->persist($selection);
            $selections[] = $selection;
        }

        
        $films = [];
        $filmsData = [
            ['titre' => 'Killers of the Flower Moon', 'annee_prod' => '2023', 'annee_sortie' => '2023', 'duree' => 206, 'synopsis' => 'Dans les années 1920, des meurtres mystérieux frappent la nation Osage après la découverte de pétrole sur leurs terres.'],
            ['titre' => 'Oppenheimer', 'annee_prod' => '2023', 'annee_sortie' => '2023', 'duree' => 180, 'synopsis' => 'L\'histoire de J. Robert Oppenheimer et le développement de la bombe atomique.'],
            ['titre' => 'Dune: Deuxième partie', 'annee_prod' => '2024', 'annee_sortie' => '2024', 'duree' => 166, 'synopsis' => 'Paul Atréides s\'unit avec Chani et les Fremen pour se venger contre ceux qui ont détruit sa famille.'],
            ['titre' => 'Once Upon a Time in Hollywood', 'annee_prod' => '2019', 'annee_sortie' => '2019', 'duree' => 161, 'synopsis' => 'Un acteur de télévision en déclin et sa doublure cascadeur cherchent la célébrité dans l\'industrie du film.'],
            ['titre' => 'Inception', 'annee_prod' => '2010', 'annee_sortie' => '2010', 'duree' => 148, 'synopsis' => 'Un voleur qui s\'empare des secrets des gens à travers leurs rêves se voit offrir une chance de rédemption.'],
        ];

        
        $realisateursIndex = [0, 2, 3, 1, 2]; 

        foreach ($filmsData as $index => $data) {
            $film = new Film();
            $film->setTitre($data['titre']);
            $film->setAnneeProduction($data['annee_prod']);
            $film->setAnneeSortie($data['annee_sortie']);
            $film->setDuree($data['duree']);
            $film->setSynopsis($data['synopsis']);
            $film->setSelection($selections[array_rand($selections)]);
            $film->setRealisateur($vips[$realisateursIndex[$index]]);

            $manager->persist($film);
            $films[] = $film;
        }

        
        
        $castingsData = [
            [0, 4], 
            [1, 7], 
            [2, 7], 
            [2, 8], 
            [3, 4], 
            [3, 5], 
            [4, 4], 
            [4, 6], 
        ];

        foreach ($castingsData as $data) {
            $casting = new Casting();
            $casting->setFilm($films[$data[0]]);
            $casting->setVip($vips[$data[1]]);
            $manager->persist($casting);
        }

        
        $salles = [];
        $sallesData = [
            ['nom' => 'Grand Théâtre Lumière', 'capacite' => 2300],
            ['nom' => 'Salle Debussy', 'capacite' => 1000],
            ['nom' => 'Salle du Soixantième', 'capacite' => 800],
            ['nom' => 'Salle Bazin', 'capacite' => 600],
            ['nom' => 'Salle Buñuel', 'capacite' => 500],
        ];

        foreach ($sallesData as $data) {
            $salle = new Salle();
            $salle->setNom($data['nom']);
            $salle->setCapacite($data['capacite']);
            $manager->persist($salle);
            $salles[] = $salle;
        }

        
        $seances = [];

        foreach ($films as $index => $film) {
            $seance = new Seance();
            $seance->setSalle($salles[array_rand($salles)]);
            $seance->setFilm($film);

            $manager->persist($seance);
            $seances[] = $seance;
        }

        
        $projectionDates = [
            new \DateTime('2026-05-12 20:00:00'),
            new \DateTime('2026-05-13 14:00:00'),
            new \DateTime('2026-05-14 11:00:00'),
            new \DateTime('2026-05-15 19:00:00'),
            new \DateTime('2026-05-16 16:00:00'),
            new \DateTime('2026-05-18 21:00:00'),
            new \DateTime('2026-05-20 10:00:00'),
            new \DateTime('2026-05-23 18:30:00'),
        ];

        foreach ($seances as $index => $seance) {
            $dateDebut = $projectionDates[$index] ?? $projectionDates[0];

            
            $projection = new Projection();
            $debut = clone $dateDebut;
            $fin = clone $dateDebut;
            $fin->modify('+' . $seance->getFilm()->getDuree() . ' minutes');
            $projection->setDebut($debut);
            $projection->setFin($fin);
            $projection->setSeance($seance);
            $manager->persist($projection);
        }

        
        $typesHebergement = [];
        $typesData = ['Hôtel 5 étoiles', 'Hôtel 4 étoiles', 'Villa', 'Appartement de luxe', 'Résidence'];

        foreach ($typesData as $nom) {
            $type = new TypeHebergement();
            $type->setNom($nom);
            $manager->persist($type);
            $typesHebergement[] = $type;
        }

        
        $hebergements = [];
        $hebergementsData = [
            ['nom' => 'Hôtel Martinez', 'adresse' => '73 Boulevard de la Croisette, 06400 Cannes'],
            ['nom' => 'Hôtel Barrière Le Majestic', 'adresse' => '10 Boulevard de la Croisette, 06400 Cannes'],
            ['nom' => 'InterContinental Carlton', 'adresse' => '58 Boulevard de la Croisette, 06400 Cannes'],
            ['nom' => 'Villa Eden Roc', 'adresse' => 'Cap d\'Antibes, 06160 Antibes'],
            ['nom' => 'Résidence La Belle Époque', 'adresse' => '15 Rue d\'Antibes, 06400 Cannes'],
            ['nom' => 'Hôtel Le Grand Pavois', 'adresse' => '50 Boulevard de la Croisette, 06400 Cannes'],
        ];

        foreach ($hebergementsData as $index => $data) {
            $hebergement = new Hebergement();
            $hebergement->setNom($data['nom']);
            $hebergement->setAdresse($data['adresse']);
            $hebergement->setGerant($hebergeurUsers[array_rand($hebergeurUsers)]);
            $hebergement->setTypeHebergement($typesHebergement[array_rand($typesHebergement)]);

            $manager->persist($hebergement);
            $hebergements[] = $hebergement;
        }

        
        $services = [];
        $servicesData = ['WiFi', 'Piscine', 'Spa', 'Salle de sport', 'Restaurant gastronomique', 'Service voiturier', 'Conciergerie 24h/24', 'Blanchisserie'];

        foreach ($servicesData as $nom) {
            $service = new Service();
            $service->setNom($nom);
            $manager->persist($service);
            $services[] = $service;
        }

        
        foreach ($hebergements as $hebergement) {
            
            $nbServices = rand(3, 6);
            $servicesChoisis = array_rand($services, $nbServices);

            if (!is_array($servicesChoisis)) {
                $servicesChoisis = [$servicesChoisis];
            }

            foreach ($servicesChoisis as $serviceIndex) {
                $hebergement->addService($services[$serviceIndex]);
            }
        }

        
        foreach ($hebergements as $hebergement) {
            
            for ($jour = 1; $jour <= 15; ++$jour) {
                $place = new Place();
                $place->setNombreJour($jour);
                $place->setNombrePlace(rand(5, 30));
                $place->setHebergement($hebergement);
                $manager->persist($place);
            }
        }

        
        
        foreach ($vips as $index => $vip) {
            if ($index < 5) { 
                $reservation = new Reservation();
                $reservation->setVip($vip);
                $reservation->setHebergement($hebergements[$index % count($hebergements)]);
                $reservation->setJourDebut(rand(1, 5));
                $reservation->setJourFin(rand(6, 12));
                $reservation->setNombrePersonne(rand(1, 4));
                $manager->persist($reservation);
            }
        }

        
        $actions = [];
        $actionsVipData = [
            'Organiser une conférence de presse',
            'Réserver une table au restaurant',
            'Prévoir un transfert aéroport',
            'Envoyer le programme du festival',
            'Confirmer la présence à la montée des marches',
        ];

        $actionsHebData = [
            'Réparer la climatisation de la suite',
            'Organiser le nettoyage supplémentaire',
            'Changer les draps (allergie)',
            'Vérifier le mini-bar',
            'Installer un lit d\'appoint',
        ];

        
        foreach ($actionsVipData as $contenu) {
            $action = new Action();
            $action->setContenu($contenu);
            $action->setEffectuee(1 === rand(0, 1));
            $action->setType(Action::TYPE_VIP);

            $randomVip = $vips[array_rand($vips)];
            $randomStaff = $staffUsers[array_rand($staffUsers)];

            $action->setVip($randomVip);
            $action->setStaff($randomStaff);

            $manager->persist($action);
            $actions[] = $action;
        }

        
        foreach ($actionsHebData as $contenu) {
            $action = new Action();
            $action->setContenu($contenu);
            $action->setEffectuee(1 === rand(0, 1));
            $action->setType(Action::TYPE_HEBERGEMENT);

            $randomVip = $vips[array_rand($vips)];
            $randomStaff = $staffUsers[array_rand($staffUsers)];

            $action->setVip($randomVip);
            $action->setStaff($randomStaff);

            $manager->persist($action);
            $actions[] = $action;
        }

        
        $echanges = [];
        $echangesData = [
            'Bonjour, merci de confirmer votre arrivée à Cannes.',
            'Votre hébergement est confirmé. Souhaitez-vous des services additionnels?',
            'Rappel: conférence de presse demain à 14h.',
            'Merci de nous faire savoir vos préférences alimentaires.',
            'Votre accréditation est prête à être récupérée.',
        ];

        foreach ($vips as $index => $vip) {
            if ($index < 5) {
                $echange = new Echange();
                $echange->setDestinataire($vip);
                $echange->setExpediteur($staffUsers[array_rand($staffUsers)]);
                $echange->setContenu($echangesData[$index]);

                $dateEchange = new \DateTime('2026-04-' . (15 + $index));
                $dateEchange->setTime(rand(9, 18), rand(0, 59), 0);
                $echange->setDate($dateEchange);
                $manager->persist($echange);
                $echanges[] = $echange;
            }
        }

        
        foreach ($echanges as $index => $echange) {
            
            $nbActions = rand(1, 2);
            $actionsChoisies = array_rand($actions, $nbActions);

            if (!is_array($actionsChoisies)) {
                $actionsChoisies = [$actionsChoisies];
            }

            foreach ($actionsChoisies as $actionIndex) {
                $action = $actions[$actionIndex];

                
                $exp = $echange->getExpediteur();
                $dest = $echange->getDestinataire();

                
                $involvedVip = ($exp && $exp->isVip()) ? $exp : (($dest && $dest->isVip()) ? $dest : null);

                
                $involvedStaff = ($exp && in_array('ROLE_STAFF', $exp->getRoles())) ? $exp : (($dest && in_array('ROLE_STAFF', $dest->getRoles())) ? $dest : $staffUsers[0]);

                
                $isHebContact = in_array('ROLE_HEBERGEUR', $exp->getRoles()) || in_array('ROLE_HEBERGEUR', $dest->getRoles());

                if ($involvedVip) {
                    $action->setVip($involvedVip);
                    $action->setStaff($involvedStaff);
                    $action->setType($isHebContact ? Action::TYPE_HEBERGEMENT : Action::TYPE_VIP);
                } else {
                    
                    $action->setVip($vips[0]);
                    $action->setStaff($involvedStaff);
                    $action->setType($isHebContact ? Action::TYPE_HEBERGEMENT : Action::TYPE_VIP);
                }

                $relation = new Relation();
                $relation->setEchange($echange);
                $relation->setAction($action);
                $manager->persist($relation);
            }
        }

        
        $manager->flush();
    }
}
