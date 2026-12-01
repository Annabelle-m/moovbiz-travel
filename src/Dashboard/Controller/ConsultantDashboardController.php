<?php

namespace App\Dashboard\Controller;

use App\Booking\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

final class ConsultantDashboardController extends AbstractController
{
    #[Route('/consultant/dashboard', name: Routes::CONSULTANT_DASHBOARD)]
    public function dashboard(BookingRepository $bookingRepository): Response
    {
        $this->denyAccessUnlessGranted(Role::CONSULTANT); 

        $user = $this->getUser();
        $now = new \DateTimeImmutable();

        // Récupérer toutes les réservations triées par départ
        $allBookings = $bookingRepository->findBy(
            ['user' => $user],
            ['departureDate' => 'ASC']
        );

        $upcomingBookings = [];
        $pastBookings = [];

        foreach ($allBookings as $booking) {
            $departureDate = $booking->getDepartureDate();
            if ($departureDate && $departureDate < $now) {
                $pastBookings[] = $booking;
            } else {
                $upcomingBookings[] = $booking;
            }
        }

        return $this->render('dashboard/consultant/index.html.twig', [
            'upcomingBookings' => $upcomingBookings ?? [],
            'pastBookings' => $pastBookings ?? [],
        ]);
    }
}
