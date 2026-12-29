<?php

namespace App\Flight\Model;

final class Airport
{
    public function __construct(
        public readonly string $code,
        public readonly string $city,
        public readonly string $country,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly string $timezone,
    ) {
    }

    /** Label shown in the search form and stored on bookings, e.g. "Rome, Italie (FCO)". */
    public function label(): string
    {
        return sprintf('%s, %s (%s)', $this->city, $this->country, $this->code);
    }
}
