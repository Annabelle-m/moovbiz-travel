<?php

namespace App\Booking\Form;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder

            /* ===================== TRAJET ALLER ===================== */

            ->add('departureCity', TextType::class, [
                'label' => 'Ville de départ',
            ])

            ->add('arrivalCity', TextType::class, [
                'label' => 'Ville d’arrivée',
            ])

            ->add('departureDate', DateType::class, [
                'label' => 'Date de départ',
                'widget' => 'single_text',
            ])

            ->add('departureTime', TimeType::class, [
                'label' => 'Heure de départ',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('arrivalDate', DateType::class, [
                'label' => 'Date d’arrivée',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('arrivalTime', TimeType::class, [
                'label' => 'Heure d’arrivée',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('outboundAirline', TextType::class, [
                'label' => 'Compagnie (aller)',
                'required' => false,
            ])

            ->add('outboundFlightNumber', TextType::class, [
                'label' => 'Numéro de vol (aller)',
                'required' => false,
            ])

            /* ===================== TRAJET RETOUR ===================== */

            ->add('returnCity', TextType::class, [
                'label' => 'Ville de retour',
                'required' => false,
            ])

            ->add('returnDate', DateType::class, [
                'label' => 'Date de retour',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('returnTime', TimeType::class, [
                'label' => 'Heure de retour',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('arrivalReturnCity', TextType::class, [
                'label' => 'Ville d’arrivée (retour)',
                'required' => false,
            ])

            ->add('arrivalReturnDate', DateType::class, [
                'label' => 'Date d’arrivée (retour)',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('arrivalReturnTime', TimeType::class, [
                'label' => 'Heure d’arrivée (retour)',
                'widget' => 'single_text',
                'required' => false,
            ])

            ->add('inboundAirline', TextType::class, [
                'label' => 'Compagnie (retour)',
                'required' => false,
            ])

            ->add('inboundFlightNumber', TextType::class, [
                'label' => 'Numéro de vol (retour)',
                'required' => false,
            ])

            /* ===================== OPTIONS ===================== */

            ->add('travelClass', ChoiceType::class, [
                'label' => 'Classe',
                'choices' => [
                    'Économique' => 'economy',
                    'Premium Économie' => 'premium_economy',
                    'Business' => 'business',
                    'Première' => 'first',
                ],
            ])

            ->add('amount', MoneyType::class, [
                'label' => 'Montant',
                'currency' => 'EUR',
            ])

            ->add('status', EnumType::class, [
                'class' => Status::class,
                'label' => 'Statut',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Booking::class,
        ]);
    }
}
