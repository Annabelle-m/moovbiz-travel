<?php

namespace App\Travel\Model;

/** An airport, a station, or a city for hotels and cars. */
final class Place
{
    public function __construct(
        public readonly string $city,
        public readonly string $country,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly string $timezone,
        /** IATA code, airports only. */
        public readonly ?string $code = null,
        /** Name of the station, when it is not just the city. */
        public readonly ?string $name = null,
    ) {
    }

    /** Label shown in the search form and stored on bookings, e.g. "Rome, Italie (FCO)". */
    public function label(): string
    {
        return sprintf('%s, %s%s', $this->name ?? $this->city, $this->country, $this->code ? " ($this->code)" : '');
    }

    /** Short name for the results. */
    public function shortName(): string
    {
        return $this->code ?? $this->city;
    }
}
