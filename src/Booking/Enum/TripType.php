<?php

namespace App\Booking\Enum;

/**
 * What a booking is for. The booking columns are shared by the four types:
 *
 *  | column                 | flight, train       | hotel               | car                  |
 *  |------------------------|---------------------|---------------------|----------------------|
 *  | departure / return     | outbound / inbound  | check-in / out      | pick-up / drop-off   |
 *  | outboundAirline        | carrier             | hotel               | rental company       |
 *  | outboundFlightNumber   | flight or train no. | hotel category      | model                |
 *  | travelClass            | travel class        | room type           | vehicle category     |
 *
 * Hotels and cars have one city: departureCity and arrivalCity are the same.
 */
enum TripType: string
{
    case FLIGHT = 'flight';
    case TRAIN = 'train';
    case HOTEL = 'hotel';
    case CAR = 'car';

    public function label(): string
    {
        return match ($this) {
            self::FLIGHT => 'Vol',
            self::TRAIN => 'Train',
            self::HOTEL => 'Hôtel',
            self::CAR => 'Voiture',
        };
    }

    public function pluralLabel(): string
    {
        return $this->label() . 's';
    }

    /** Icon of the ui.icon() Twig macro. */
    public function icon(): string
    {
        return match ($this) {
            self::FLIGHT => 'plane',
            self::TRAIN => 'train',
            self::HOTEL => 'bed',
            self::CAR => 'car',
        };
    }

    /** Going from one city to another, as opposed to staying in one. */
    public function isRoute(): bool
    {
        return $this === self::FLIGHT || $this === self::TRAIN;
    }

    /** Document the traveller receives once the booking is paid. */
    public function document(): string
    {
        return $this->isRoute() ? 'billet' : 'bon de réservation';
    }

    /** @return non-empty-list<string> */
    public function classes(): array
    {
        return match ($this) {
            self::FLIGHT => ['Économique', 'Premium', 'Affaires'],
            self::TRAIN => ['Seconde', 'Première'],
            self::HOTEL => ['Standard', 'Supérieure', 'Suite'],
            self::CAR => ['Citadine', 'Berline', 'SUV'],
        };
    }

    public function classLabel(): string
    {
        return match ($this) {
            self::FLIGHT, self::TRAIN => 'Classe de voyage',
            self::HOTEL => 'Type de chambre',
            self::CAR => 'Catégorie',
        };
    }
}
