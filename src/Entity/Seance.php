<?php

namespace App\Entity;

use App\Domain\Film\Entity\Film;
use App\Repository\SeanceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SeanceRepository::class)]
class Seance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;


    #[ORM\ManyToOne(inversedBy: 'seances')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Salle $salle = null;

    #[ORM\ManyToOne(inversedBy: 'seances')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Film $film = null;


    
    #[ORM\OneToMany(targetEntity: Projection::class, mappedBy: 'seance')]
    private Collection $projections;

    public function __construct()
    {
        $this->projections = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }


    public function getSalle(): ?Salle
    {
        return $this->salle;
    }

    public function setSalle(?Salle $salle): static
    {
        $this->salle = $salle;

        return $this;
    }

    public function getFilm(): ?Film
    {
        return $this->film;
    }

    public function setFilm(?Film $film): static
    {
        $this->film = $film;


        return $this;
    }

    
    public function getProjections(): Collection
    {
        return $this->projections;
    }

    public function addProjection(Projection $projection): static
    {
        if (!$this->projections->contains($projection)) {
            $this->projections->add($projection);
            $projection->setSeance($this);
        }

        return $this;
    }

    public function removeProjection(Projection $projection): static
    {
        if ($this->projections->removeElement($projection)) {
            
            if ($projection->getSeance() === $this) {
                $projection->setSeance(null);
            }
        }

        return $this;
    }
}
