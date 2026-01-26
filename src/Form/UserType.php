<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\BirthdayType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Doctrine\ORM\EntityRepository;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder

            /* ===================== IDENTITÉ ===================== */

            ->add('firstName', TextType::class, [
                'label' => 'Prénom',
            ])

            ->add('lastName', TextType::class, [
                'label' => 'Nom',
            ])

            ->add('birthDate', BirthdayType::class, [
                'label' => 'Date de naissance',
                'required' => false,
                'widget' => 'choice',
                'years' => range(date('Y') - 100, date('Y')),
            ])

            /* ===================== CONTACT ===================== */

            ->add('email', EmailType::class, [
                'label' => 'Email',
            ])

            ->add('phone', IntegerType::class, [
                'label' => 'Téléphone',
                'required' => false,
            ])

            ->add('address', TextType::class, [
                'label' => 'Adresse',
                'required' => false,
            ])

            ->add('zipCode', TextType::class, [
                'label' => 'Code postal',
                'required' => false,
            ])

            ->add('city', TextType::class, [
                'label' => 'Ville',
                'required' => false,
            ])

            /* ===================== COMPTE ===================== */

            ->add('password', PasswordType::class, [
                'label' => 'Mot de passe',
                'mapped' => false,
                'required' => $options['require_password'],
                'attr' => [
                    'autocomplete' => 'new-password',
                ],
            ])

            ->add('budget', MoneyType::class, [
                'label' => 'Budget',
                'currency' => 'EUR',
            ])

            ->add('isActive', CheckboxType::class, [
                'label' => 'Compte actif',
                'required' => false,
            ])
            ->add('referentAdmin', EntityType::class, [
                'class' => User::class,
                'label' => 'Administrateur référent',
                'required' => false,
                'choice_label' => fn(User $user) =>
                sprintf(
                    '%s %s (%s)',
                    $user->getFirstName(),
                    $user->getLastName(),
                    $user->getEmail()
                ),
                'query_builder' => function (EntityRepository $er) {
                    return $er->createQueryBuilder('u')
                        ->where('JSON_CONTAINS(u.roles, :role) = 1')
                        ->setParameter('role', json_encode('ROLE_ADMIN'))
                        ->orderBy('u.lastName', 'ASC');
                },
                'placeholder' => 'Aucun',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'require_password' => true, // inscription par défaut
        ]);

        $resolver->setAllowedTypes('require_password', 'bool');
    }
}
