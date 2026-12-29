<?php

namespace App\Booking\Service;

use App\Booking\Exception\InvalidBookingRequestException;

/** Departure and optional return date of a trip, checked on the server. */
final class TripDates
{
    private const FORMAT = 'Y-m-d';

    private function __construct(
        public readonly \DateTimeImmutable $departure,
        public readonly ?\DateTimeImmutable $return,
    ) {
    }

    /**
     * @param string $departure date as sent by the form (YYYY-MM-DD)
     * @param string $return    same format, empty for a one-way trip
     *
     * @throws InvalidBookingRequestException when a date is malformed, in the past or out of order
     */
    public static function fromInput(string $departure, string $return = ''): self
    {
        $departureDate = self::parse($departure);
        $returnDate = $return !== '' ? self::parse($return) : null;

        if ($departureDate < new \DateTimeImmutable('today')) {
            throw new InvalidBookingRequestException('La date de départ ne peut pas être passée.');
        }
        if ($returnDate && $returnDate < $departureDate) {
            throw new InvalidBookingRequestException('La date de retour ne peut pas précéder la date de départ.');
        }

        return new self($departureDate, $returnDate);
    }

    private static function parse(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!' . self::FORMAT, $value);
        // The comparison refuses overflowing dates such as 2026-02-31.
        if (!$date || $date->format(self::FORMAT) !== $value) {
            throw new InvalidBookingRequestException('Date de voyage invalide.');
        }

        return $date;
    }
}
