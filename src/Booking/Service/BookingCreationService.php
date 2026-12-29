<?php

namespace App\Booking\Service;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Exception\IncompleteBookingDataException;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Repository\BookingRepository;

/** Turns the flight selection posted from the results page into a persisted booking. */
final class BookingCreationService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingApprovalPolicy $approvalPolicy,
        private readonly FlightSimulation $flights,
    ) {
    }

    /**
     * @param array<string, mixed> $data posted selection (see results page hidden fields)
     *
     * @throws IncompleteBookingDataException when the search part is missing
     * @throws InvalidBookingRequestException when the dates or flights are invalid, or the trip cap or budget is exceeded
     */
    public function createFromSelection(User $user, array $data, bool $isAdmin): Booking
    {
        $departureCity = $this->text($data, 'departureCity');
        $arrivalCity = $this->text($data, 'arrivalCity');
        $departureDate = $this->text($data, 'departureDate');
        $travelClass = $this->text($data, 'travelClass');

        if (!$departureCity || !$arrivalCity || !$departureDate || !$travelClass) {
            throw new IncompleteBookingDataException('Données de réservation incomplètes.');
        }

        $returnDate = $this->text($data, 'returnDate');
        $dates = TripDates::fromInput($departureDate, $returnDate);

        $outboundAirline = $this->text($data, 'outboundAirline');
        $outboundFlightNumber = $this->text($data, 'outboundFlightNumber');
        $departureTime = $this->text($data, 'departureTime');
        $arrivalTime = $this->text($data, 'arrivalTime');

        if (!$outboundAirline || !$outboundFlightNumber || !$departureTime || !$arrivalTime) {
            throw new InvalidBookingRequestException('Veuillez sélectionner un vol aller.');
        }

        $inboundFlightNumber = $this->text($data, 'inboundFlightNumber');
        $hasReturn = $dates->return !== null;

        $outbound = $this->flights->findAvailable($outboundFlightNumber);
        $inbound = $hasReturn ? $this->flights->findAvailable($inboundFlightNumber) : null;
        if (!$outbound || !isset($outbound['outboundFlightNumber']) || ($hasReturn && (!$inbound || !isset($inbound['inboundFlightNumber'])))) {
            throw new InvalidBookingRequestException('Ce vol n’est plus disponible, veuillez refaire votre recherche.');
        }
        if ($inbound && $dates->return == $dates->departure && $inbound['returnTime'] < $outbound['arrivalTime']) {
            throw new InvalidBookingRequestException('Le vol retour part avant l’arrivée du vol aller.');
        }
        $amount = (float) $outbound['amount'] + (float) ($inbound['amount'] ?? 0);

        if (!$isAdmin && $this->approvalPolicy->exceedsCap($user, $amount)) {
            throw new InvalidBookingRequestException(sprintf(
                'Ce voyage dépasse votre plafond par voyage (%d €).',
                $user->getTripCap()
            ));
        }

        $now = new \DateTimeImmutable();
        if (!$isAdmin && $user->getBudget() > 0) {
            $remaining = $this->approvalPolicy->remainingBudget(
                $user,
                $this->bookings->getCommittedAmountByUserAndYear($user, (int) $now->format('Y'))
            );
            if ($amount > $remaining) {
                throw new InvalidBookingRequestException(sprintf(
                    'Ce voyage dépasse votre budget annuel restant (%s €).',
                    number_format($remaining, 0, ',', ' ')
                ));
            }
        }

        $booking = (new Booking())
            ->setUser($user)
            ->setDepartureCity($departureCity)
            ->setArrivalCity($arrivalCity)
            ->setDepartureDate($dates->departure)
            ->setArrivalDate($dates->departure)
            ->setDepartureTime($outbound['departureTime'])
            ->setArrivalTime($outbound['arrivalTime'])
            ->setOutboundAirline(trim($outbound['outboundAirline']))
            ->setOutboundFlightNumber($outboundFlightNumber)
            ->setTravelClass($travelClass)
            ->setAmount($amount)
            ->setStatus($this->approvalPolicy->statusFor($user, $isAdmin, $amount))
            ->setCreatedAt($now)
            ->setUpdatedAt($now);

        if ($inbound) {
            $booking
                ->setReturnCity($arrivalCity)
                ->setArrivalReturnCity($departureCity)
                ->setReturnDate($dates->return)
                ->setArrivalReturnDate($dates->return)
                ->setReturnTime($inbound['returnTime'])
                ->setArrivalReturnTime($inbound['arrivalReturnTime'])
                ->setInboundAirline($inbound['inboundAirline'])
                ->setInboundFlightNumber($inboundFlightNumber);
        }

        $this->bookings->save($booking);

        return $booking;
    }

    /** @param array<string, mixed> $data */
    private function text(array $data, string $key): string
    {
        return trim((string) ($data[$key] ?? ''));
    }
}
