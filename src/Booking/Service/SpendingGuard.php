<?php

namespace App\Booking\Service;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Repository\BookingRepository;

/** Refuses trips over the per-trip cap or the remaining yearly budget. Administrators are exempt. */
final class SpendingGuard
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BookingApprovalPolicy $approvalPolicy,
    ) {
    }

    /**
     * @param Booking|null $existing booking whose price changes: its current amount is not counted twice
     *
     * @throws InvalidBookingRequestException
     */
    public function assertAllowed(User $user, float $amount, ?Booking $existing = null): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($this->approvalPolicy->exceedsCap($user, $amount)) {
            throw new InvalidBookingRequestException(sprintf('Ce voyage dépasse votre plafond par voyage (%d €).', $user->getTripCap()));
        }
        if ($user->getBudget() <= 0) {
            return; // not allocated yet
        }

        $year = ($existing?->getCreatedAt() ?? new \DateTimeImmutable())->format('Y');
        $committed = $this->bookings->getCommittedAmountByUserAndYear($user, (int) $year) - (float) $existing?->getAmount();
        $remaining = $this->approvalPolicy->remainingBudget($user, $committed);
        if ($amount > $remaining) {
            throw new InvalidBookingRequestException(sprintf(
                'Ce voyage dépasse votre budget annuel restant (%s €).',
                number_format($remaining, 0, ',', ' ')
            ));
        }
    }
}
