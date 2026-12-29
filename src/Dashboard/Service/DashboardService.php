<?php

namespace App\Dashboard\Service;

use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use App\Booking\Enum\Status;
use App\Booking\Repository\BookingRepository;
use App\Budget\Repository\BudgetRepository;

/** Builds the figures shown on the admin and consultant dashboards. */
final class DashboardService
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly BudgetRepository $budgets,
        private readonly UserRepository $users,
    ) {
    }

    /**
     * @return array{upcomingBookings: array, bookingTotal: int, budgetSpent: float, budgetTotal: float, pendingBookings: array, inactiveUsers: int, monthlySpend: array}
     */
    public function adminOverview(User $admin, int $year): array
    {
        $company = $admin->getCompany();
        if (!$company) {
            return ['upcomingBookings' => [], 'bookingTotal' => 0, 'budgetSpent' => 0, 'budgetTotal' => 0, 'pendingBookings' => [], 'inactiveUsers' => 0, 'monthlySpend' => []];
        }

        return [
            'upcomingBookings' => $this->bookings->findUpcomingByCompany($company),
            'bookingTotal' => $this->bookings->countByCompanyAndYear($company, $year),
            // Spent = approved bookings only.
            'budgetSpent' => $this->bookings->getApprovedAmountByCompanyAndYear($company, $year),
            'budgetTotal' => $this->budgets->getOrCreateYearBudget($company, $year)->getAmountTotal(),
            'pendingBookings' => $this->bookings->findByCompanyAndStatus($company, Status::PENDING),
            'inactiveUsers' => $this->users->count(['company' => $company, 'isActive' => false]),
            'monthlySpend' => $this->monthlySpend($this->bookings->findByCompanyAndStatus($company, Status::APPROVED)),
        ];
    }

    /**
     * Approved amounts by departure month, from two months ago to three months ahead.
     *
     * @return list<array{month: \DateTimeImmutable, total: float, current: bool}>
     */
    private function monthlySpend(array $approved): array
    {
        $current = new \DateTimeImmutable('first day of this month midnight');
        $months = [];
        for ($offset = -2; $offset <= 3; ++$offset) {
            $month = $current->modify(sprintf('%+d months', $offset));
            $months[$month->format('Y-m')] = ['month' => $month, 'total' => 0.0, 'current' => $offset === 0];
        }
        foreach ($approved as $booking) {
            $key = $booking->getDepartureDate()?->format('Y-m');
            if (isset($months[$key])) {
                $months[$key]['total'] += (float) $booking->getAmount();
            }
        }

        return array_values($months);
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
