<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Validator\Constraints as Assert;
use App\Entity\User;

class UserProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('phone', TextType::class, [
                'label' => 'Téléphone',
                'data' => '0' . $builder->getData()->getPhone(), // ajoute le zéro au début
            ])
            ->add('address', TextType::class, [
                'label' => 'Adresse :',
            ])
            ->add('zipCode', TextType::class, [
                'label' => 'Code postal :',
            ])
            ->add('city', TextType::class, [
                'label' => 'Ville :',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
