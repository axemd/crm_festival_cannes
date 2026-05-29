<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'vipReservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Vip $vip = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Hebergement $hebergement = null;

    #[ORM\Column]
    private ?int $jour_debut = null;

    #[ORM\Column]
    private ?int $jour_fin = null;

    #[ORM\Column]
    private ?int $nombre_personne = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getVip(): ?Vip
    {
        return $this->vip;
    }

    public function setVip(?Vip $vip): static
    {
        $this->vip = $vip;

        return $this;
    }

    public function getHebergement(): ?Hebergement
    {
        return $this->hebergement;
    }

    public function setHebergement(?Hebergement $hebergement): static
    {
        $this->hebergement = $hebergement;

        return $this;
    }


    public function getJourDebut(): ?int
    {
        return $this->jour_debut;
    }

    public function setJourDebut(int $jour_debut): static
    {
        $this->jour_debut = $jour_debut;

        return $this;
    }

    public function getJourFin(): ?int
    {
        return $this->jour_fin;
    }

    public function setJourFin(int $jour_fin): static
    {
        $this->jour_fin = $jour_fin;

        return $this;
    }

    public function getNombrePersonne(): ?int
    {
        return $this->nombre_personne;
    }

    public function setNombrePersonne(int $nombre_personne): static
    {
        $this->nombre_personne = $nombre_personne;

        return $this;
    }
}
