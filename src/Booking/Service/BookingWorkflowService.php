<?php

namespace App\Booking\Service;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Booking\Exception\InvalidBookingTransitionException;
use App\Booking\Repository\BookingRepository;
use App\Payment\Exception\PaymentException;
use App\Payment\Service\BookingPaymentService;

/** Status changes of a booking (approve, reject, cancel) and the rules that guard them. */
final class BookingWorkflowService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingPaymentService $payments,
    ) {
    }

    public function approve(Booking $booking): void
    {
        $this->requirePending($booking, Status::APPROVED);
        $this->changeStatus($booking, Status::APPROVED);
    }

    public function reject(Booking $booking): void
    {
        $this->requirePending($booking, Status::REJECTED);
        $this->changeStatus($booking, Status::REJECTED);
    }

    /**
     * A paid trip is cancelled with the airline and refunded first.
     *
     * @throws InvalidBookingTransitionException
     * @throws PaymentException when the airline or the bank refuses; the booking is then left as it was
     */
    public function cancel(Booking $booking): void
    {
        if (!$this->canBeCancelled($booking)) {
            throw InvalidBookingTransitionException::from($booking->getStatus(), Status::CANCELLED);
        }
        $this->payments->release($booking);
        $this->changeStatus($booking, Status::CANCELLED);
    }

    /** A booking can be cancelled while pending or approved, and before departure once it is paid. */
    public function canBeCancelled(Booking $booking): bool
    {
        return in_array($booking->getStatus(), [Status::PENDING, Status::APPROVED], true)
            && !($booking->isPaid() && $booking->isDeparted());
    }

    private function requirePending(Booking $booking, Status $target): void
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw InvalidBookingTransitionException::from($booking->getStatus(), $target);
        }
    }

    private function changeStatus(Booking $booking, Status $status): void
    {
        $booking->setStatus($status);
        $booking->setUpdatedAt(new \DateTimeImmutable());
        $this->bookings->save($booking);
    }
}
