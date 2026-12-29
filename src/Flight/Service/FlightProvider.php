<?php

namespace App\Flight\Service;

use App\Booking\Entity\Booking;
use App\Flight\Exception\FlightProviderException;
use App\Flight\Model\FlightCriteria;
use App\Flight\Model\FlightOffer;
use App\Flight\Model\Ticket;
use App\Flight\Model\Traveller;

/** A flight supplier. Every method may throw a FlightProviderException. */
interface FlightProvider
{
    /** Name stored on bookings, so that a trip is always ordered from the supplier that offered it. */
    public function name(): string;

    /**
     * @return list<FlightOffer> cheapest first
     *
     * @throws FlightProviderException
     */
    public function search(FlightCriteria $criteria): array;

    /**
     * Finds the flights of a booking again, at today's price: offers expire long before an administrator approves.
     *
     * @throws FlightProviderException when the flights are not sold any more
     */
    public function refresh(Booking $booking): FlightOffer;

    /** @throws FlightProviderException */
    public function issue(FlightOffer $offer, Traveller $traveller): Ticket;

    /** @throws FlightProviderException */
    public function cancel(string $orderId): void;
}
