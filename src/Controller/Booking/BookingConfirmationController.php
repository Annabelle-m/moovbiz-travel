<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_CONSULTANT')]
class BookingConfirmationController extends AbstractController
{
    #[Route('/{id}/confirmation', name: 'booking_confirmation', methods: ['GET'])]
    public function bookingConfirmation(Booking $booking): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        // Sécurité : la réservation appartient à l'utilisateur connecté
        if ($booking->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $this->addFlash(type: 'success', message: 'Votre demande de réservation est bien prise en compte');

        // =============================
        // Détermination du layout selon le rôle
        // =============================
        $isAdmin = $this->isGranted(attribute: 'ROLE_ADMIN');

        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? 'admin_dashboard'
            : 'consultant_dashboard';

        return $this->render(view: 'booking/booking_confirmation.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'booking' => $booking,
        ]);
    }
}
