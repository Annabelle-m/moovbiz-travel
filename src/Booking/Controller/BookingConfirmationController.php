<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Account\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: 'ROLE_CONSULTANT')]
class BookingConfirmationController extends AbstractController
{
    #[Route(path: '/{id}/confirmation', name: 'booking_confirmation', methods: ['GET'])]
    public function bookingConfirmation(Booking $booking): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        $isAdmin = $this->isGranted(attribute: 'ROLE_ADMIN');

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
            $this->addFlash(type: 'success', message: 'Votre demande de réservation est bien prise en compte.');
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

        return $this->render(view: 'booking/booking_confirmation.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'booking' => $booking,
        ]);
    }
}
