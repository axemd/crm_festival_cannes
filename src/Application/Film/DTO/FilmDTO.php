<?php

namespace App\Application\Film\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class FilmDTO
{
    public ?int $id = null;

    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 255)]
    public string $titre = '';

    #[Assert\NotBlank]
    public string $anneeProduction = '';

    #[Assert\NotBlank]
    public string $anneeSortie = '';

    #[Assert\Type(type: 'integer')]
    #[Assert\GreaterThan(0)]
    public int $duree = 0;

    #[Assert\NotBlank]
    public string $synopsis = '';

    
    
    

    public ?\App\Entity\Selection $selection = null;

    public ?\App\Entity\Vip $realisateur = null;
}
