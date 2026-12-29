<?php

namespace App\Flight\Model;

use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\TripDates;

/** A validated flight search. */
final class FlightCriteria
{
    public const TRAVEL_CLASSES = ['Économique', 'Premium', 'Affaires'];

    public function __construct(
        public readonly Airport $origin,
        public readonly Airport $destination,
        public readonly \DateTimeImmutable $departure,
        public readonly ?\DateTimeImmutable $return,
        public readonly string $travelClass,
    ) {
        if ($origin->code === $destination->code) {
            throw new InvalidBookingRequestException('Choisissez deux villes différentes.');
        }
        if (!in_array($travelClass, self::TRAVEL_CLASSES, true)) {
            throw new InvalidBookingRequestException('Classe de voyage inconnue.');
        }
    }

    public static function create(Airport $origin, Airport $destination, TripDates $dates, string $travelClass): self
    {
        return new self($origin, $destination, $dates->departure, $dates->return, $travelClass);
    }
}
