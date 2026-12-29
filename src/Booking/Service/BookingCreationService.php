<?php

namespace App\Booking\Service;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Repository\BookingRepository;
use App\Travel\Model\TravelCriteria;
use App\Travel\Model\TravelOffer;

/** Turns the offer chosen on the results page into a persisted booking. */
final class BookingCreationService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingApprovalPolicy $approvalPolicy,
        private readonly SpendingGuard $spending,
    ) {
    }

    /** @throws InvalidBookingRequestException when the trip cap or the budget is exceeded */
    public function create(User $user, TravelCriteria $criteria, TravelOffer $offer): Booking
    {
        $amount = (float) $offer->amount;
        $this->spending->assertAllowed($user, $amount);

        $now = new \DateTimeImmutable();
        $outbound = $offer->outbound;
        $booking = (new Booking())
            ->setUser($user)
            ->setType($criteria->type)
            ->setDepartureCity($criteria->origin->label())
            ->setArrivalCity($criteria->destination->label())
            ->setDepartureDate($outbound->departure->setTime(0, 0))
            ->setDepartureTime($outbound->departure->format('H:i'))
            ->setArrivalDate($outbound->arrival->setTime(0, 0))
            ->setArrivalTime($outbound->arrival->format('H:i'))
            ->setOutboundAirline($outbound->supplier)
            ->setOutboundFlightNumber($outbound->reference)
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
                ->setInboundAirline($inbound->supplier)
                ->setInboundFlightNumber($inbound->reference);
        }

        if (!$criteria->type->isRoute()) {
            // The stay starts and ends in the same city: its end is the "return" of the booking.
            $booking
                ->setArrivalDate($outbound->departure->setTime(0, 0))
                ->setArrivalTime(null)
                ->setReturnDate($outbound->arrival->setTime(0, 0))
                ->setReturnTime($outbound->arrival->format('H:i'));
        }

        $this->bookings->save($booking);

        return $booking;
    }
}
