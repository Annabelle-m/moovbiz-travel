<?php

namespace App\Flight\Model;

/** A whole trip (outbound and optional return) at one price, in euros. */
final class FlightOffer
{
    public function __construct(
        public readonly string $id,
        public readonly string $provider,
        /** Decimal string, kept exactly as the supplier sent it. */
        public readonly string $amount,
        public readonly FlightLeg $outbound,
        public readonly ?FlightLeg $inbound = null,
        /** Passenger id given by the supplier, needed to order. */
        public readonly ?string $passengerId = null,
    ) {
    }
}
