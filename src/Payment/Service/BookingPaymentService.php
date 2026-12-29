<?php

namespace App\Payment\Service;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Repository\BookingRepository;
use App\Booking\Service\BookingApprovalPolicy;
use App\Booking\Service\BookingNotifier;
use App\Booking\Service\SpendingGuard;
use App\Flight\Exception\FlightProviderException;
use App\Flight\Model\FlightOffer;
use App\Flight\Model\Traveller;
use App\Flight\Service\FlightSearch;
use App\Payment\Exception\PaymentException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * From an approved booking to a ticket: check the price, take the payment, order the flights.
 * The money is given back whenever the ticket cannot be issued.
 */
final class BookingPaymentService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookingRepository $bookings,
        private readonly FlightSearch $flights,
        private readonly PaymentGateways $gateways,
        private readonly SpendingGuard $spending,
        private readonly BookingApprovalPolicy $approvalPolicy,
        private readonly BookingNotifier $notifier,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Opens a payment page and returns its address.
     *
     * @throws PaymentException
     */
    public function start(Booking $booking, Traveller $traveller, string $returnUrl, string $cancelUrl): string
    {
        // A page opened earlier may have been paid meanwhile: never let the same trip be paid twice.
        if ($this->complete($booking)) {
            return $returnUrl;
        }
        $this->assertPayable($booking);
        if ($booking->getPaymentReference()) {
            $this->gateways->get($booking->getPaymentGateway())->close($booking);
            $booking->setPayment(null, null);
        }

        $offer = $this->currentOffer($booking);
        if ((float) $offer->amount > (float) $booking->getAmount()) {
            $this->raisePrice($booking, $offer);
        }

        $booking->setAmount($offer->amount)->setTraveller($traveller->toArray());
        $gateway = $this->gateways->current();
        $session = $gateway->start($booking, $returnUrl, $cancelUrl);
        $booking->setPayment($gateway->name(), $session->reference);
        $this->save($booking);

        return $session->url;
    }

    /**
     * Issues the ticket once the payment is confirmed by the gateway. Safe to call several times.
     *
     * @return bool true when the booking is paid and its ticket issued, false when nothing was paid
     *
     * @throws PaymentException when the payment was refunded because no ticket could be issued
     */
    public function complete(Booking $booking): bool
    {
        if ($booking->isPaid()) {
            return $booking->getTicketReference() !== null;
        }
        if ($booking->getRefundedAt() || !$booking->getPaymentReference()
            || !$this->gateways->get($booking->getPaymentGateway())->isPaid($booking)) {
            return false;
        }
        if (!$this->claim($booking)) {
            return $booking->getTicketReference() !== null; // another request is already doing it
        }

        try {
            if ($booking->getStatus() !== Status::APPROVED) {
                throw new FlightProviderException('Cette réservation n’est plus validée.');
            }
            $offer = $this->currentOffer($booking);
            if ((float) $offer->amount > (float) $booking->getAmount()) {
                throw new FlightProviderException('Le prix du vol a augmenté pendant le paiement.');
            }
            $ticket = $this->flights->provider((string) $booking->getFlightProvider())
                ->issue($offer, Traveller::fromInput($booking->getTraveller() ?? []));
        } catch (FlightProviderException|PaymentException|InvalidBookingRequestException $e) {
            $this->logger->error('Ticket not issued, payment refunded', ['booking' => $booking->getId(), 'exception' => $e]);
            $this->refundWithoutTicket($booking);
            throw new PaymentException('Le billet n’a pas pu être émis : ' . lcfirst($e->getMessage()) . ' Le paiement est remboursé.', previous: $e);
        }

        $booking->setTicket($ticket->reference, $ticket->orderId);
        $this->save($booking);
        $this->notifier->notifyTicket($booking);

        return true;
    }

    /**
     * Before a cancellation: cancels the ticket and refunds the traveller, or closes the open payment page.
     *
     * @throws PaymentException
     */
    public function release(Booking $booking): void
    {
        if (!$booking->isPaid()) {
            if ($booking->getPaymentReference() && !$booking->getRefundedAt()) {
                $this->gateways->get($booking->getPaymentGateway())->close($booking);
            }
            $booking->setTraveller(null);

            return;
        }

        if ($booking->getFlightOrderId()) {
            try {
                $this->flights->provider((string) $booking->getFlightProvider())->cancel($booking->getFlightOrderId());
            } catch (FlightProviderException $e) {
                $this->logger->error('Ticket not cancelled', ['booking' => $booking->getId(), 'exception' => $e]);
                throw new PaymentException('La compagnie n’a pas pu annuler le billet. Réessayez plus tard.', previous: $e);
            }
            // Saved at once: if the refund fails, the next try starts from there.
            $booking->clearFlightOrder();
            $this->save($booking);
        }

        $this->gateways->get($booking->getPaymentGateway())->refund($booking);
        $booking->setRefundedAt(new \DateTimeImmutable())->setTraveller(null);
        $this->save($booking);
    }

    /** Marks the booking as paid, for one request only when several arrive together. */
    private function claim(Booking $booking): bool
    {
        $claimed = false;
        $this->em->wrapInTransaction(function () use ($booking, &$claimed): void {
            $reference = $booking->getPaymentReference();
            $this->em->refresh($booking, LockMode::PESSIMISTIC_WRITE);
            if ($booking->getPaidAt() === null && $booking->getPaymentReference() === $reference) {
                $booking->setPaidAt(new \DateTimeImmutable());
                $claimed = true;
            }
        });

        return $claimed;
    }

    private function refundWithoutTicket(Booking $booking): void
    {
        try {
            $this->gateways->get($booking->getPaymentGateway())->refund($booking);
        } catch (PaymentException $e) {
            // The booking stays marked as paid: cancelling it tries the refund again.
            $this->logger->critical('Refund failed', ['booking' => $booking->getId(), 'exception' => $e]);
            throw new PaymentException('Le billet n’a pas pu être émis et le remboursement a échoué : demandez à votre administrateur d’annuler la réservation.', previous: $e);
        }
        // Back to an approved, unpaid booking: the traveller can try again.
        $booking->setPaidAt(null)->setPayment(null, null)->setTraveller(null);
        $this->save($booking);
    }

    private function assertPayable(Booking $booking): void
    {
        if (!$booking->isPayable()) {
            throw new PaymentException('Cette réservation ne peut pas être payée.');
        }
    }

    private function currentOffer(Booking $booking): FlightOffer
    {
        try {
            return $this->flights->provider((string) $booking->getFlightProvider())->refresh($booking);
        } catch (FlightProviderException $e) {
            $this->logger->warning('Price check failed', ['booking' => $booking->getId(), 'exception' => $e]);
            throw new PaymentException($e->getMessage(), previous: $e);
        }
    }

    /**
     * The traveller has to agree to the new price, and an administrator too when the rules say so.
     *
     * @throws PaymentException always
     */
    private function raisePrice(Booking $booking, FlightOffer $offer): never
    {
        $user = $booking->getUser();
        $price = number_format((float) $offer->amount, 2, ',', ' ');
        try {
            $this->spending->assertAllowed($user, (float) $offer->amount, $booking);
        } catch (InvalidBookingRequestException $e) {
            throw new PaymentException(sprintf('Le vol coûte maintenant %s €. %s', $price, $e->getMessage()), previous: $e);
        }

        $booking->setAmount($offer->amount)
            ->setStatus($this->approvalPolicy->statusFor($user, $user->isAdmin(), (float) $offer->amount));
        $this->save($booking);
        if ($booking->getStatus() === Status::PENDING) {
            $this->notifier->notify($booking);
            throw new PaymentException(sprintf('Le vol coûte maintenant %s € : votre administrateur doit valider ce nouveau prix.', $price));
        }

        throw new PaymentException(sprintf('Le vol coûte maintenant %s €. Vérifiez ce nouveau prix avant de payer.', $price));
    }

    private function save(Booking $booking): void
    {
        $booking->setUpdatedAt(new \DateTimeImmutable());
        $this->bookings->save($booking);
    }
}
