<?php

namespace App\Flight\Model;

/** One way of a trip. Times are local to each airport. */
final class FlightLeg
{
    public function __construct(
        public readonly string $airline,
        public readonly string $flightNumber,
        public readonly \DateTimeImmutable $departure,
        public readonly \DateTimeImmutable $arrival,
        public readonly int $stops = 0,
    ) {
    }

    /** Calendar days between departure and arrival, e.g. 1 for a night flight. */
    public function dayOffset(): int
    {
        return (int) $this->departure->setTime(0, 0)->diff($this->arrival->setTime(0, 0))->format('%r%a');
    }
}
