<?php

namespace App\Booking\Service;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Repository\BookingRepository;
use App\Flight\Model\FlightCriteria;
use App\Flight\Model\FlightOffer;

/** Turns the flight offer chosen on the results page into a persisted booking. */
final class BookingCreationService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingApprovalPolicy $approvalPolicy,
        private readonly SpendingGuard $spending,
    ) {
    }

    /** @throws InvalidBookingRequestException when the trip cap or the budget is exceeded */
    public function create(User $user, FlightCriteria $criteria, FlightOffer $offer): Booking
    {
        $amount = (float) $offer->amount;
        $this->spending->assertAllowed($user, $amount);

        $now = new \DateTimeImmutable();
        $outbound = $offer->outbound;
        $booking = (new Booking())
            ->setUser($user)
            ->setDepartureCity($criteria->origin->label())
            ->setArrivalCity($criteria->destination->label())
            ->setDepartureDate($outbound->departure->setTime(0, 0))
            ->setDepartureTime($outbound->departure->format('H:i'))
            ->setArrivalDate($outbound->arrival->setTime(0, 0))
            ->setArrivalTime($outbound->arrival->format('H:i'))
            ->setOutboundAirline($outbound->airline)
            ->setOutboundFlightNumber($outbound->flightNumber)
            ->setTravelClass($criteria->travelClass)
            ->setFlightProvider($offer->provider)
            ->setAmount($offer->amount)
            ->setStatus($this->approvalPolicy->statusFor($user, $user->isAdmin(), $amount))
            ->setCreatedAt($now)
            ->setUpdatedAt($now);

        if ($inbound = $offer->inbound) {
            $booking
                ->setReturnCity($criteria->destination->label())
                ->setArrivalReturnCity($criteria->origin->label())
                ->setReturnDate($inbound->departure->setTime(0, 0))
                ->setReturnTime($inbound->departure->format('H:i'))
                ->setArrivalReturnDate($inbound->arrival->setTime(0, 0))
                ->setArrivalReturnTime($inbound->arrival->format('H:i'))
                ->setInboundAirline($inbound->airline)
                ->setInboundFlightNumber($inbound->flightNumber);
        }

        $this->bookings->save($booking);

        return $booking;
    }
}
