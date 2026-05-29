<?php

namespace App\Form;

use App\Entity\Hebergement;
use App\Entity\Reservation;
use App\Entity\User;
use App\Entity\Vip;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('jour_debut', null, [
                'label' => 'Jour de début',
                'attr' => ['min' => 1]
            ])
            ->add('jour_fin', null, [
                'label' => 'Jour de fin',
                'attr' => ['min' => 1]
            ])
            ->add('nombre_personne');

        if ($options['is_staff']) {
            $builder->add('vip', EntityType::class, [
                'class' => Vip::class,
                'choice_label' => function (Vip $vip) {
                    return $vip->getPrenom() . ' ' . $vip->getNom();
                },
                'placeholder' => 'Sélectionnez un VIP',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
            'is_staff' => false,
        ]);

        $resolver->setAllowedTypes('is_staff', 'bool');
    }
}
