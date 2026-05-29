<?php

namespace App\Form;

use App\Entity\Hebergement;
use App\Entity\Service;
use App\Entity\TypeHebergement;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class HebergementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('adresse')
            ->add('typeHebergement', EntityType::class, [
                'class' => TypeHebergement::class,
                'choice_label' => 'nom',
            ]);

        if ($options['display_gerant']) {
            $builder->add('gerant', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $user) {
                    return $user->getPrenom() . ' ' . $user->getNom();
                },
                'query_builder' => function (\Doctrine\ORM\EntityRepository $er) {
                    return $er->createQueryBuilder('u')
                        ->where('u.roles LIKE :role')
                        ->setParameter('role', '%"ROLE_HEBERGEUR"%');
                },
            ]);
        }

        $builder->add('services', EntityType::class, [
            'class' => Service::class,
            'choice_label' => 'nom',
            'multiple' => true,   
            'expanded' => true,   
        ])
            ->add('places', CollectionType::class, [
                'entry_type' => PlaceType::class,
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => false,
                'entry_options' => ['label' => false],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Hebergement::class,
            'display_gerant' => true,
        ]);

        $resolver->setAllowedTypes('display_gerant', 'bool');
    }
}
