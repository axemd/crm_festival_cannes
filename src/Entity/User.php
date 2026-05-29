<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_LOGIN', fields: ['login'])]
#[UniqueEntity(fields: ['login'], message: 'Cet identifiant existe déjà.')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'discr', type: 'string')]
#[ORM\DiscriminatorMap(['user' => User::class, 'vip' => Vip::class])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $login = null;

    
    #[ORM\Column]
    private array $roles = [];

    
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    private ?string $prenom = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    
    #[ORM\OneToMany(targetEntity: Hebergement::class, mappedBy: 'gerant')]
    private Collection $hebergements;



    
    #[ORM\OneToMany(targetEntity: Echange::class, mappedBy: 'expediteur', orphanRemoval: true)]
    private Collection $echangesEnvoyes;

    
    #[ORM\OneToMany(targetEntity: Echange::class, mappedBy: 'destinataire', orphanRemoval: true)]
    private Collection $echangesRecus;


    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'staff')]
    private Collection $reservations;

    public function __construct()
    {
        $this->hebergements = new ArrayCollection();
        $this->echangesEnvoyes = new ArrayCollection();
        $this->echangesRecus = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(string $login): static
    {
        $this->login = $login;

        return $this;
    }

    
    public function getUserIdentifier(): string
    {
        return (string) $this->login;
    }

    
    public function getRoles(): array
    {
        $roles = $this->roles;
        
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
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

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);

        return $data;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        
    }

    
    public function getHebergements(): Collection
    {
        return $this->hebergements;
    }

    public function addHebergement(Hebergement $hebergement): static
    {
        if (!$this->hebergements->contains($hebergement)) {
            $this->hebergements->add($hebergement);
            $hebergement->setGerant($this);
        }

        return $this;
    }

    public function removeHebergement(Hebergement $hebergement): static
    {
        if ($this->hebergements->removeElement($hebergement)) {
            
            if ($hebergement->getGerant() === $this) {
                $hebergement->setGerant(null);
            }
        }

        return $this;
    }

    
    public function getEchangesEnvoyes(): Collection
    {
        return $this->echangesEnvoyes;
    }

    public function addEchangesEnvoye(Echange $echange): static
    {
        if (!$this->echangesEnvoyes->contains($echange)) {
            $this->echangesEnvoyes->add($echange);
            $echange->setExpediteur($this);
        }

        return $this;
    }

    public function removeEchangesEnvoye(Echange $echange): static
    {
        if ($this->echangesEnvoyes->removeElement($echange)) {
            
            if ($echange->getExpediteur() === $this) {
                $echange->setExpediteur(null);
            }
        }

        return $this;
    }

    
    public function getEchangesRecus(): Collection
    {
        return $this->echangesRecus;
    }

    public function addEchangesRecu(Echange $echange): static
    {
        if (!$this->echangesRecus->contains($echange)) {
            $this->echangesRecus->add($echange);
            $echange->setDestinataire($this);
        }

        return $this;
    }

    public function removeEchangesRecu(Echange $echange): static
    {
        if ($this->echangesRecus->removeElement($echange)) {
            
            if ($echange->getDestinataire() === $this) {
                $echange->setDestinataire(null);
            }
        }

        return $this;
    }



    public function isVip(): bool
    {
        return in_array('ROLE_VIP', $this->getRoles());
    }

    public function isStaff(): bool
    {
        return in_array('ROLE_STAFF', $this->getRoles()) ||
            in_array('ROLE_STAFF_VIP', $this->getRoles()) ||
            in_array('ROLE_STAFF_HEBERGEUR', $this->getRoles());
    }
}

