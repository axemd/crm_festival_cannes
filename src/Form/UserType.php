<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('login', null, [
                'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
                'label_attr' => ['class' => 'text-white-50']
            ])
            ->add('prenom', TextType::class, [
                'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
                'label_attr' => ['class' => 'text-white-50']
            ])
            ->add('nom', TextType::class, [
                'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
                'label_attr' => ['class' => 'text-white-50']
            ])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo de profil (Fichier image)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '5M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ],
                        'mimeTypesMessage' => 'Veuillez uploader une image valide (JPG, PNG, WEBP)',
                    ])
                ],
                'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
                'label_attr' => ['class' => 'text-white-50']
            ]);

        if (!$options['lock_role'] && $options['is_staff']) {
            $builder->add('roles', ChoiceType::class, [
                'choices' => [
                    'Staff VIP' => 'ROLE_STAFF_VIP',
                    'Staff Hébergeur' => 'ROLE_STAFF_HEBERGEUR',
                    'Hébergeur' => 'ROLE_HEBERGEUR',
                ],
                'multiple' => true,
                'expanded' => true,
            ]);
        }

        $builder->add('password', \Symfony\Component\Form\Extension\Core\Type\PasswordType::class, [
            'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
            'label_attr' => ['class' => 'text-white-50'],
            'required' => $options['is_new']
        ]);
        $builder->addEventListener(\Symfony\Component\Form\FormEvents::PRE_SET_DATA, function (\Symfony\Component\Form\FormEvent $event) use ($options) {
            $user = $event->getData();
            $form = $event->getForm();

            if ($user instanceof \App\Entity\Vip && $options['is_staff']) {
                $form
                    ->add('fonction', TextType::class, [
                        'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
                        'label_attr' => ['class' => 'text-white-50']
                    ])
                    ->add('nationalite', TextType::class, [
                        'attr' => ['class' => 'form-control bg-dark text-white border-secondary'],
                        'label_attr' => ['class' => 'text-white-50']
                    ])
                    ->add('coefficient_importance', ChoiceType::class, [
                        'choices' => [
                            '1 - Très faible' => 1,
                            '2 - Faible' => 2,
                            '3 - Moyen' => 3,
                            '4 - Élevé' => 4,
                            '5 - Très élevé' => 5,
                        ],
                        'attr' => ['class' => 'form-select bg-dark text-white border-secondary'],
                        'label_attr' => ['class' => 'text-white-50']
                    ])
                    ->add('niveauPriseEnCharge', \Symfony\Bridge\Doctrine\Form\Type\EntityType::class, [
                        'class' => \App\Entity\NiveauPriseEnCharge::class,
                        'choice_label' => 'libelle',
                        'attr' => ['class' => 'form-select bg-dark text-white border-secondary'],
                        'label_attr' => ['class' => 'text-white-50']
                    ]);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'lock_role' => false,
            'is_new' => true,
            'is_staff' => false,
        ]);
    }
}
