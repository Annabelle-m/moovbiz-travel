<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Account\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingConfirmationController extends AbstractController
{
    #[Route(path: '/{id}/confirmation', name: Routes::BOOKING_CONFIRMATION, methods: ['GET'])]
    public function bookingConfirmation(Booking $booking, LayoutResolver $layoutResolver): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        $isAdmin = $this->isGranted(attribute: Role::ADMIN);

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
            $this->addFlash(type: FlashType::SUCCESS, message: 'Votre demande de réservation est bien prise en compte.');
        }

        return $this->render('booking/booking_confirmation.html.twig', [
            'booking' => $booking,
        ] + $layoutResolver->viewContext());
    }
}
