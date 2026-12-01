<?php

namespace App\Booking\Service;

use App\Account\Entity\Company;
use App\Account\Entity\User;
use App\Booking\Enum\Status;
use App\Booking\Repository\BookingRepository;

/** Read-side use cases for bookings: what each screen needs, grouped in one place. */
final class BookingQueryService
{
    public function __construct(private readonly BookingRepository $bookings)
    {
    }

    /**
     * @return array{upcoming: array, past: array, cancelled: array}
     */
    public function forUser(User $user): array
    {
        return [
            'upcoming' => $this->bookings->findUpcomingByUser($user),
            'past' => $this->bookings->findPastByUser($user),
            'cancelled' => $this->bookings->findCancelledByUser($user),
        ];
    }

    public function forCompany(Company $company): array
    {
        return $this->bookings->findByCompany($company);
    }

    public function pendingForCompany(Company $company): array
    {
        return $this->bookings->findByCompanyAndStatus($company, Status::PENDING);
    }
}
