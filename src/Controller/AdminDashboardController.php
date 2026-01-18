<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/admin')]
class AdminDashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function index(): Response
    {
        $totalBudget = 50000; // exemple
        $usersCount = 10; 
        $bookingsCount = 25;

        return $this->render('dashboard/admin/index.html.twig', [
            'totalBudget' => $totalBudget,
            'usersCount' => $usersCount,
            'bookingsCount' => $bookingsCount,
        ]);
    }

    #[Route('/users', name: 'admin_users')]
    public function users(): Response
    {
        return $this->render('dashboard/admin/users.html.twig');
    }

    #[Route('/bookings', name: 'admin_bookings')]
    public function bookings(): Response
    {
        return $this->render('dashboard/admin/bookings.html.twig');
    }

    #[Route('/expenses', name: 'admin_expenses')]
    public function expenses(): Response
    {
        return $this->render('dashboard/admin/expenses.html.twig');
    }

    #[Route('/budget', name: 'admin_budget')]
    public function budget(): Response
    {
        return $this->render('dashboard/admin/budget.html.twig');
    }

    #[Route('/statistics', name: 'admin_statistics')]
    public function statistics(): Response
    {
        return $this->render('dashboard/admin/statistics.html.twig');
    }
}
