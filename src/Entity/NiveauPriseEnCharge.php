<?php

namespace App\Entity;

use App\Repository\NiveauPriseEnChargeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NiveauPriseEnChargeRepository::class)]
class NiveauPriseEnCharge
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $libelle = null;

    
    #[ORM\OneToMany(targetEntity: Vip::class, mappedBy: 'niveauPriseEnCharge')]
    private Collection $vips;

    public function __construct()
    {
        $this->vips = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLibelle(): ?string
    {
        return $this->libelle;
    }

    public function setLibelle(string $libelle): static
    {
        $this->libelle = $libelle;

        return $this;
    }

    
    public function getVips(): Collection
    {
        return $this->vips;
    }

    public function addVip(Vip $vip): static
    {
        if (!$this->vips->contains($vip)) {
            $this->vips->add($vip);
            $vip->setNiveauPriseEnCharge($this);
        }

        return $this;
    }

    public function removeVip(Vip $vip): static
    {
        if ($this->vips->removeElement($vip)) {
            
            if ($vip->getNiveauPriseEnCharge() === $this) {
                $vip->setNiveauPriseEnCharge(null);
            }
        }

        return $this;
    }
}
