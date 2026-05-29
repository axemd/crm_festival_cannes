<?php

namespace App\Entity;

use App\Domain\Film\Entity\Film;
use App\Repository\VipRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VipRepository::class)]
class Vip extends User
{

    #[ORM\ManyToOne(inversedBy: 'vips')]
    #[ORM\JoinColumn(nullable: false)]
    private ?NiveauPriseEnCharge $niveauPriseEnCharge = null;

    #[ORM\Column(length: 255)]
    private ?string $fonction = null;

    #[ORM\Column(length: 255)]
    private ?string $nationalite = null;

    #[ORM\Column]
    private ?int $coefficient_importance = null;



    
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'vip')]
    private Collection $vipReservations;

    
    #[ORM\OneToMany(targetEntity: Casting::class, mappedBy: 'vip')]
    private Collection $castings;

    
    #[ORM\OneToMany(targetEntity: Film::class, mappedBy: 'realisateur')]
    private Collection $films;

    public function __construct()
    {
        parent::__construct();

        $this->vipReservations = new ArrayCollection();
        $this->castings = new ArrayCollection();
        $this->films = new ArrayCollection();
    }



    public function getNiveauPriseEnCharge(): ?NiveauPriseEnCharge
    {
        return $this->niveauPriseEnCharge;
    }

    public function setNiveauPriseEnCharge(?NiveauPriseEnCharge $niveauPriseEnCharge): static
    {
        $this->niveauPriseEnCharge = $niveauPriseEnCharge;

        return $this;
    }



    public function getFonction(): ?string
    {
        return $this->fonction;
    }

    public function setFonction(string $fonction): static
    {
        $this->fonction = $fonction;

        return $this;
    }

    public function getNationalite(): ?string
    {
        return $this->nationalite;
    }

    public function setNationalite(string $nationalite): static
    {
        $this->nationalite = $nationalite;

        return $this;
    }

    public function getCoefficientImportance(): ?int
    {
        return $this->coefficient_importance;
    }

    public function setCoefficientImportance(int $coefficient_importance): static
    {
        $this->coefficient_importance = $coefficient_importance;

        return $this;
    }



    
    public function getVipReservations(): Collection
    {
        return $this->vipReservations;
    }

    public function addVipReservation(Reservation $vipReservation): static
    {
        if (!$this->vipReservations->contains($vipReservation)) {
            $this->vipReservations->add($vipReservation);
            $vipReservation->setVip($this);
        }

        return $this;
    }

    public function removeVipReservation(Reservation $vipReservation): static
    {
        if ($this->vipReservations->removeElement($vipReservation)) {
            
            if ($vipReservation->getVip() === $this) {
                $vipReservation->setVip(null);
            }
        }

        return $this;
    }

    
    public function getCastings(): Collection
    {
        return $this->castings;
    }

    public function addCasting(Casting $casting): static
    {
        if (!$this->castings->contains($casting)) {
            $this->castings->add($casting);
            $casting->setVip($this);
        }

        return $this;
    }

    public function removeCasting(Casting $casting): static
    {
        if ($this->castings->removeElement($casting)) {
            
            if ($casting->getVip() === $this) {
                $casting->setVip(null);
            }
        }

        return $this;
    }

    
    public function getFilms(): Collection
    {
        return $this->films;
    }

    public function addFilm(Film $film): static
    {
        if (!$this->films->contains($film)) {
            $this->films->add($film);
            $film->setRealisateur($this);
        }

        return $this;
    }

    public function removeFilm(Film $film): static
    {
        if ($this->films->removeElement($film)) {
            
            if ($film->getRealisateur() === $this) {
                $film->setRealisateur(null);
            }
        }

        return $this;
    }
}
