<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/dashboard/consultant')]
class ConsultantDashboardController extends AbstractController
{
    #[Route('', name: 'consultant_dashboard')]
    public function index(): Response
    {
        return $this->render('dashboard/consultant/index.html.twig', [
            'budget' => [
                'spent' => 8200,
                'total' => 12000,
            ],
            'upcomingBookings' => [],
        ]);
    }

    #[Route('/bookings', name: 'booking_list')]
    public function bookings(): Response
    {
        return $this->render('dashboard/consultant/bookings.html.twig');
    }

    #[Route('/bookings/new', name: 'booking_new_request')]
    public function newBooking(): Response
    {
        return $this->render('dashboard/consultant/bookings_new.html.twig');
    }
}
