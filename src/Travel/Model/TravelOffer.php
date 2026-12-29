<?php

namespace App\Travel\Model;

/** A whole trip (outbound and optional return), a stay or a rental at one price, in euros. */
final class TravelOffer
{
    public function __construct(
        public readonly string $id,
        public readonly string $provider,
        /** Decimal string, kept exactly as the supplier sent it. */
        public readonly string $amount,
        public readonly Segment $outbound,
        public readonly ?Segment $inbound = null,
        /** Passenger id given by the supplier, needed to order. */
        public readonly ?string $passengerId = null,
    ) {
    }
}
