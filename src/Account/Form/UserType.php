<?php

namespace App\Account\Form;

use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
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
use App\Shared\Constant\Role;
use App\Shared\Constant\Limit;

class UserType extends AbstractType
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $admins = array_filter(
            $this->userRepository->findAll(),
            static fn (User $user) => in_array(Role::ADMIN, $user->getRoles(), true)
        );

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
                'years' => range(date('Y') - Limit::BIRTH_YEAR_RANGE, date('Y')),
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

            /* ===================== RÉFÉRENT ADMIN ===================== */

            ->add('referentAdmin', EntityType::class, [
                'class' => User::class,
                'label' => 'Administrateur référent',
                'required' => false,
                'choices' => $admins,
                'choice_label' => static fn (User $user) => sprintf(
                    '%s %s (%s)',
                    $user->getFirstName(),
                    $user->getLastName(),
                    $user->getEmail()
                ),
                'placeholder' => 'Aucun',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'require_password' => true,
        ]);

        $resolver->setAllowedTypes('require_password', 'bool');
    }
}
