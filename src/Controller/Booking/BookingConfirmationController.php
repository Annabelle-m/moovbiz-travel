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

        return $this->render('booking/booking_confirmation.html.twig', [
            'booking' => $booking,
        ]);
    }
}
