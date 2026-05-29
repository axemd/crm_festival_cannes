<?php

namespace App\Form;

use App\Domain\Film\Entity\Film;
use App\Entity\Jury;
use App\Entity\Selection;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SelectionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('libelle', null, [
                'label' => 'Libellé',
                'attr' => ['class' => 'form-control', 'placeholder' => 'Nom de la sélection'],
            ])
            ->add('jury', EntityType::class, [
                'class' => Jury::class,
                'choice_label' => 'nom',
                'label' => 'Jury',
                'placeholder' => 'Choisir un jury',
                'required' => false,
            ])
            ->add('films', EntityType::class, [
                'class' => Film::class,
                'choice_label' => 'titre',
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'label' => 'Films de cette sélection',
                'by_reference' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Selection::class,
        ]);
    }
}
