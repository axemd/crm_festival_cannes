<?php

namespace App\Form;

use App\Entity\Action;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ActionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        
        $action = $options['data'] ?? null;
        $hasType = $action && $action->getType() !== null;

        $builder
            ->add('vip', \Symfony\Bridge\Doctrine\Form\Type\EntityType::class, [
                'class' => \App\Entity\Vip::class,
                'choice_label' => fn($vip) => $vip->getPrenom() . ' ' . $vip->getNom(),
                'label' => 'VIP Concerné',
                'placeholder' => 'Sélectionnez un VIP',
            ])
            ->add('type', \Symfony\Component\Form\Extension\Core\Type\ChoiceType::class, [
                'choices' => [
                    'VIP' => Action::TYPE_VIP,
                    'Hébergement' => Action::TYPE_HEBERGEMENT,
                ],
                'required' => true,
                'placeholder' => 'Sélectionnez une catégorie',
                'label' => 'Catégorie',
                'disabled' => $hasType,
                'attr' => $hasType ? ['style' => 'display:none'] : [],
                'row_attr' => $hasType ? ['style' => 'display:none'] : []
            ])
            ->add('contenu')
            ->add('effectuee')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Action::class,
        ]);
    }
}
