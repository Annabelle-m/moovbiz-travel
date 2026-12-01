<?php

namespace App\Booking\Service;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Booking\Exception\InvalidBookingTransitionException;
use App\Booking\Repository\BookingRepository;

/** Status changes of a booking (approve, reject, cancel) and the rules that guard them. */
final class BookingWorkflowService
{
    public function __construct(private readonly BookingRepository $bookings)
    {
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

    public function cancel(Booking $booking): void
    {
        // Only an approved booking can be cancelled (as the confirmation page requires).
        if ($booking->getStatus() !== Status::APPROVED) {
            throw InvalidBookingTransitionException::from($booking->getStatus(), Status::CANCELLED);
        }
        $this->changeStatus($booking, Status::CANCELLED);
    }

    /** A booking can be cancelled from the confirmation page while pending or approved. */
    public function canBeCancelled(Booking $booking): bool
    {
        return in_array($booking->getStatus(), [Status::PENDING, Status::APPROVED], true);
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
