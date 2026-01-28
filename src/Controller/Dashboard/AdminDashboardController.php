<?php

namespace App\Controller\Dashboard;

use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\BudgetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdminDashboardController extends AbstractController
{
    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    public function index(
        BookingRepository $bookingRepository,
        BudgetRepository $budgetRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        /** @var User $user */
        $user = $this->getUser();
        $company = $user->getCompany();

        $year = (int) date('Y');

        /* ================= BOOKINGS ================= */

        // Réservations à venir (UTILISÉES PAR LE TWIG)
        $upcomingBookings = $bookingRepository->findUpcomingByCompany($company);

        // Stats
        $bookingTotal = $bookingRepository->countByCompanyAndYear($company, $year);
        $budgetSpent  = $bookingRepository->getTotalAmountByCompanyAndYear($company, $year);

        /* ================= BUDGET ================= */

        $yearBudget  = $budgetRepository->getOrCreateYearBudget($company, $year);
        $budgetTotal = $yearBudget->getAmountTotal();

        return $this->render('dashboard/admin/index.html.twig', [
            // 🔥 OBLIGATOIRES POUR LE TWIG
            'upcomingBookings' => $upcomingBookings,

            // Stats
            'bookingTotal' => $bookingTotal,
            'budgetSpent'  => $budgetSpent,
            'budgetTotal'  => $budgetTotal,
        ]);
    }
}
