<?php

namespace App\Form;

use App\Entity\Projection;
use App\Entity\Seance;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('debut', DateTimeType::class, [
                'label' => 'Date et heure de début',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('fin', DateTimeType::class, [
                'label' => 'Date et heure de fin',
                'widget' => 'single_text',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('seance', EntityType::class, [
                'class' => Seance::class,
                'choice_label' => function (Seance $seance) {
                    $film = $seance->getFilm();
                    $salle = $seance->getSalle();
                    return ($film ? $film->getTitre() : 'Film TBA') . ' - ' . ($salle ? $salle->getNom() : 'Salle TBA');
                },
                'label' => 'Séance',
                'placeholder' => 'Choisir une séance',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Projection::class,
        ]);
    }
}
