<?php

namespace App\Travel\Service;

use App\Booking\Entity\Booking;
use App\Travel\Exception\ProviderException;
use App\Travel\Model\TravelCriteria;
use App\Travel\Model\TravelOffer;
use App\Travel\Model\Ticket;
use App\Travel\Model\Traveller;

/** A supplier of flights, trains, hotels or cars. Every method may throw a ProviderException. */
interface TravelProvider
{
    /** Name stored on bookings, so that a trip is always ordered from the supplier that offered it. */
    public function name(): string;

    /**
     * @return list<TravelOffer> cheapest first
     *
     * @throws ProviderException
     */
    public function search(TravelCriteria $criteria): array;

    /**
     * Finds the content of a booking again, at today's price: offers expire long before an administrator approves.
     *
     * @throws ProviderException when it is not sold any more
     */
    public function refresh(Booking $booking): TravelOffer;

    /** @throws ProviderException */
    public function issue(TravelOffer $offer, Traveller $traveller): Ticket;

    /** @throws ProviderException */
    public function cancel(string $orderId): void;
}
