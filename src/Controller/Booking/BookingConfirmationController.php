<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Entity\User;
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
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        $isAdmin = $this->isGranted('ROLE_ADMIN');

        /**
         * =============================
         * SÉCURITÉ D’ACCÈS
         * =============================
         *
         * - Consultant → uniquement SES réservations
         * - Admin → réservations des users de SA société
         */
        if (!$isAdmin) {
            if ($booking->getUser() !== $user) {
                throw $this->createAccessDeniedException();
            }
        } else {
            if (
                !$booking->getUser()->getCompany() ||
                $booking->getUser()->getCompany() !== $user->getCompany()
            ) {
                throw $this->createAccessDeniedException();
            }
        }

        // Message utilisateur (uniquement pour le créateur)
        if ($booking->getUser() === $user) {
            $this->addFlash('success', 'Votre demande de réservation est bien prise en compte.');
        }

        // =============================
        // LAYOUT & ROUTES SELON LE RÔLE
        // =============================
        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? 'admin_dashboard'
            : 'consultant_dashboard';

        return $this->render('booking/booking_confirmation.html.twig', [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'booking' => $booking,
        ]);
    }
}
