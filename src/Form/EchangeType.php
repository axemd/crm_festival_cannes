<?php

namespace App\Form;

use App\Entity\Echange;
use App\Entity\User;
use App\Entity\Vip;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EchangeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options['user'];

        $builder
            ->add('contenu')
            ->add('destinataire', EntityType::class, [
                'class' => User::class,
                'choice_label' => function (User $u) use ($user) {
                    $label = $u->getPrenom() . ' ' . $u->getNom();

                    
                    if ($user->isStaff()) {
                        if ($u->isVip()) {
                            $label .= ' (VIP)';
                        } elseif (in_array('ROLE_HEBERGEUR', $u->getRoles())) {
                            $label .= ' (Hébergeur)';
                        } elseif ($u->isStaff()) {
                            $label .= ' (Staff)';
                        }
                    }

                    return $label;
                },
                'choice_attr' => function (User $u) {
                    $roles = $u->getRoles();
                    $type = 'general';

                    if (in_array('ROLE_STAFF_VIP', $roles) || in_array('ROLE_VIP', $roles)) {
                        $type = 'vip';
                    } elseif (in_array('ROLE_STAFF_HEBERGEUR', $roles) || in_array('ROLE_HEBERGEUR', $roles)) {
                        $type = 'hebergeur';
                    } elseif (in_array('ROLE_STAFF', $roles)) {
                        
                        return ['data-role' => 'staff'];
                    }

                    return ['data-role' => $type];
                },


                'placeholder' => 'Rechercher un destinataire...',
                'query_builder' => function ($er) use ($user) {
                    $qb = $er->createQueryBuilder('u');

                    
                    
                    
                    if (!$user->isStaff()) {
                        $allowedRoles = [];

                        if ($user->isVip()) {
                            $allowedRoles[] = 'ROLE_STAFF_VIP';
                            $allowedRoles[] = 'ROLE_STAFF_HEBERGEUR';
                        }

                        if (in_array('ROLE_HEBERGEUR', $user->getRoles())) {
                            $allowedRoles[] = 'ROLE_STAFF_HEBERGEUR';
                        }

                        $allowedRoles = array_unique($allowedRoles);

                        if (empty($allowedRoles)) {
                            return $qb->where('1=0');
                        }

                        $orX = $qb->expr()->orX();
                        foreach ($allowedRoles as $key => $role) {
                            $orX->add($qb->expr()->like('u.roles', ":role_$key"));
                            $qb->setParameter("role_$key", "%$role%");
                        }

                        return $qb->where($orX);
                    }

                    
                    return $qb;
                },
            ]);

        if ($user->isVip() && !$user->isStaff()) {
            $builder->add('recipient_type', \Symfony\Component\Form\Extension\Core\Type\ChoiceType::class, [
                'mapped' => false,
                'choices' => [
                    'Staff VIP' => 'vip',
                    'Staff Hébergement' => 'hebergeur',
                ],
                'label' => 'Type de destinataire',
                'attr' => ['class' => 'recipient-type-selector'],
            ]);
        }

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Echange::class,
            'user' => null,
        ]);
        $resolver->setRequired('user');
        $resolver->setAllowedTypes('user', [User::class]);

    }
}
