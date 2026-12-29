<?php

namespace App\Travel\Model;

/** One way of a trip, a hotel stay or a car rental. Times are local to each place. */
final class Segment
{
    public function __construct(
        /** Airline, railway, hotel or rental company. */
        public readonly string $supplier,
        /** Flight or train number, hotel category or car model. */
        public readonly string $reference,
        public readonly \DateTimeImmutable $departure,
        public readonly \DateTimeImmutable $arrival,
        public readonly int $stops = 0,
    ) {
    }

    /** Calendar days between start and end, e.g. 1 for a night flight. */
    public function dayOffset(): int
    {
        return (int) $this->departure->setTime(0, 0)->diff($this->arrival->setTime(0, 0))->format('%r%a');
    }
}
