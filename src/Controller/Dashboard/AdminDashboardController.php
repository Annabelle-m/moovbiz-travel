<?php

namespace App\Controller\Dashboard;

use App\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

final class AdminDashboardController extends AbstractController
{
    #[Route(path: '/admin/dashboard', name: 'admin_dashboard')]
    public function dashboard(BookingRepository $bookingRepository): Response
    {
        $this->denyAccessUnlessGranted(attribute: 'ROLE_ADMIN'); 

        $user = $this->getUser();

        // Récupérer toutes les réservations de l'utilisateur
        $allBookings = $bookingRepository->findBy(
            ['user' => $user],
            ['departureDate' => 'ASC']
        );

        $upcomingBookings = [];
        $pastBookings = [];
        $now = new \DateTimeImmutable();

        foreach ($allBookings as $booking) {
            if ($booking->getReturnDate() < $now) {
                $pastBookings[] = $booking;
            } else {
                $upcomingBookings[] = $booking;
            }
        }

        return $this->render('dashboard/admin/index.html.twig', [
            'controller_name' => 'admin/DashboardController',
            'upcomingBookings' => $upcomingBookings,
            'pastBookings' => $pastBookings,
        ]);
    }
}
