<?php

namespace App\Dashboard\Service;

use App\Account\Entity\User;
use App\Booking\Repository\BookingRepository;
use App\Budget\Repository\BudgetRepository;

/** Builds the figures shown on the admin and consultant dashboards. */
final class DashboardService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BudgetRepository $budgets,
    ) {
    }

    /**
     * @return array{upcomingBookings: array, bookingTotal: int, budgetSpent: float, budgetTotal: float}
     */
    public function adminOverview(User $admin, int $year): array
    {
        $company = $admin->getCompany();
        if (!$company) {
            return ['upcomingBookings' => [], 'bookingTotal' => 0, 'budgetSpent' => 0, 'budgetTotal' => 0];
        }

        return [
            'upcomingBookings' => $this->bookings->findUpcomingByCompany($company),
            'bookingTotal' => $this->bookings->countByCompanyAndYear($company, $year),
            // Spent = approved bookings only.
            'budgetSpent' => $this->bookings->getApprovedAmountByCompanyAndYear($company, $year),
            'budgetTotal' => $this->budgets->getOrCreateYearBudget($company, $year)->getAmountTotal(),
        ];
    }

    /**
     * @return array{upcomingBookings: array, pastBookings: array}
     */
    public function consultantOverview(User $consultant, \DateTimeImmutable $now): array
    {
        $upcoming = [];
        $past = [];

        foreach ($this->bookings->findAllByUser($consultant) as $booking) {
            $departure = $booking->getDepartureDate();
            if ($departure && $departure < $now->setTime(0, 0)) {
                $past[] = $booking;
            } else {
                $upcoming[] = $booking;
            }
        }

        return ['upcomingBookings' => $upcoming, 'pastBookings' => $past];
    }
}
