<?php

namespace App\Entity;

use App\Repository\HebergementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HebergementRepository::class)]
class Hebergement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\ManyToOne(inversedBy: 'hebergements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $gerant = null;

    #[ORM\ManyToOne(inversedBy: 'hebergements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?TypeHebergement $typeHebergement = null;

    #[ORM\Column(length: 255)]
    private ?string $adresse = null;

    
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'hebergement')]
    private Collection $reservations;

    
    #[ORM\OneToMany(targetEntity: Place::class, mappedBy: 'hebergement', cascade: ['persist', 'remove'])]
    private Collection $places;

    
    #[ORM\ManyToMany(targetEntity: Service::class, inversedBy: 'hebergements')]
    #[ORM\JoinTable(name: 'hebergement_service')]
    private Collection $services;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
        $this->places = new ArrayCollection();
        $this->services = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getGerant(): ?User
    {
        return $this->gerant;
    }

    public function setGerant(?User $gerant): static
    {
        $this->gerant = $gerant;

        return $this;
    }

    public function getTypeHebergement(): ?TypeHebergement
    {
        return $this->typeHebergement;
    }

    public function setTypeHebergement(?TypeHebergement $typeHebergement): static
    {
        $this->typeHebergement = $typeHebergement;

        return $this;
    }

    public function getAdresse(): ?string
    {
        return $this->adresse;
    }

    public function setAdresse(string $adresse): static
    {
        $this->adresse = $adresse;

        return $this;
    }

    
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setHebergement($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            if ($reservation->getHebergement() === $this) {
                $reservation->setHebergement(null);
            }
        }

        return $this;
    }

    
    public function getPlaces(): Collection
    {
        return $this->places;
    }

    public function addPlace(Place $place): static
    {
        if (!$this->places->contains($place)) {
            $this->places->add($place);
            $place->setHebergement($this);
        }

        return $this;
    }

    public function removePlace(Place $place): static
    {
        if ($this->places->removeElement($place)) {
            if ($place->getHebergement() === $this) {
                $place->setHebergement(null);
            }
        }

        return $this;
    }

    
    public function getServices(): Collection
    {
        return $this->services;
    }

    public function addService(Service $service): static
    {
        if (!$this->services->contains($service)) {
            $this->services->add($service);
        }

        return $this;
    }

    public function removeService(Service $service): static
    {
        $this->services->removeElement($service);

        return $this;
    }

    public function getMaxJour(): int
    {
        $maxJour = 0;
        foreach ($this->places as $place) {
            if ($place->getNombreJour() > $maxJour) {
                $maxJour = $place->getNombreJour();
            }
        }
        return $maxJour;
    }
}
