<?php

namespace App\Form;

use App\Application\Film\DTO\FilmDTO;
use App\Entity\Selection;
use App\Entity\Vip;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FilmType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre')
            ->add('anneeProduction')
            ->add('anneeSortie')
            ->add('duree')
            ->add('synopsis')
            ->add('selection', EntityType::class, [
                'class' => Selection::class,
                'choice_label' => 'libelle',
                'label' => 'Sélection',
                'placeholder' => 'Choisir une sélection',
                'attr' => ['class' => 'form-select'],
            ])
            ->add('realisateur', EntityType::class, [
                'class' => Vip::class,
                'choice_label' => function (Vip $vip) {
                    return $vip->getPrenom() . ' ' . $vip->getNom();
                },
                'label' => 'Réalisateur',
                'placeholder' => 'Choisir un réalisateur',
                'attr' => ['class' => 'form-select'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => FilmDTO::class,
        ]);
    }
}
