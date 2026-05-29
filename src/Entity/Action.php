<?php

namespace App\Entity;

use App\Repository\ActionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ActionRepository::class)]
class Action
{
    public const TYPE_VIP = 'vip';
    public const TYPE_HEBERGEMENT = 'hebergement';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, nullable: false)]
    private ?string $type = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $contenu = null;

    #[ORM\Column(nullable: false, options: ["default" => false])]
    private ?bool $effectuee = false;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateCreation = null;

    #[ORM\ManyToOne(inversedBy: 'actions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Vip $vip = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $staff = null;

    #[ORM\ManyToOne]
    private ?User $executeePar = null;

    
    #[ORM\OneToMany(targetEntity: Relation::class, mappedBy: 'action', orphanRemoval: true)]
    private Collection $relations;

    public function __construct()
    {
        $this->relations = new ArrayCollection();
        $this->dateCreation = new \DateTimeImmutable();
        $this->effectuee = false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): static
    {
        $this->contenu = $contenu;

        return $this;
    }

    public function isEffectuee(): ?bool
    {
        return $this->effectuee;
    }

    public function setEffectuee(bool $effectuee): static
    {
        $this->effectuee = $effectuee;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function setDateCreation(\DateTimeImmutable $dateCreation): static
    {
        $this->dateCreation = $dateCreation;

        return $this;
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

    public function getStaff(): ?User
    {
        return $this->staff;
    }

    public function setStaff(?User $staff): static
    {
        $this->staff = $staff;

        return $this;
    }

    public function getExecuteePar(): ?User
    {
        return $this->executeePar;
    }

    public function setExecuteePar(?User $executeePar): static
    {
        $this->executeePar = $executeePar;

        return $this;
    }

    
    public function getRelations(): Collection
    {
        return $this->relations;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function addRelation(Relation $relation): static
    {
        if (!$this->relations->contains($relation)) {
            $this->relations->add($relation);
            $relation->setAction($this);
        }

        return $this;
    }

    public function removeRelation(Relation $relation): static
    {
        if ($this->relations->removeElement($relation)) {
            
            if ($relation->getAction() === $this) {
                $relation->setAction(null);
            }
        }

        return $this;
    }
}
