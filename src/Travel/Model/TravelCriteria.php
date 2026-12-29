<?php

namespace App\Travel\Model;

use App\Booking\Enum\TripType;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\TripDates;

/** A validated search. For a hotel or a car, the origin is the destination and the return ends the stay. */
final class TravelCriteria
{
    public function __construct(
        public readonly TripType $type,
        public readonly Place $origin,
        public readonly Place $destination,
        public readonly \DateTimeImmutable $departure,
        public readonly ?\DateTimeImmutable $return,
        public readonly string $travelClass,
    ) {
        if ($type->isRoute() && $origin->city === $destination->city) {
            throw new InvalidBookingRequestException('Choisissez deux villes différentes.');
        }
        if (!in_array($travelClass, $type->classes(), true)) {
            throw new InvalidBookingRequestException('Catégorie inconnue.');
        }
        if ($type === TripType::CAR && !$return) {
            throw new InvalidBookingRequestException('Indiquez la date de restitution.');
        }
        if ($type === TripType::HOTEL && (!$return || $return <= $departure)) {
            throw new InvalidBookingRequestException('Le séjour doit durer au moins une nuit.');
        }
    }

    public static function create(TripType $type, Place $origin, Place $destination, TripDates $dates, string $travelClass): self
    {
        return new self($type, $origin, $destination, $dates->departure, $dates->return, $travelClass);
    }
}
