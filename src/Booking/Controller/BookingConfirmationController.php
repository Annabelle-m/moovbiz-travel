<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Security\BookingVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingConfirmationController extends AbstractController
{
    #[Route(path: '/{id}/confirmation', name: Routes::BOOKING_CONFIRMATION, methods: ['GET'])]
    public function bookingConfirmation(Booking $booking, LayoutResolver $layoutResolver): Response
    {
        $this->denyAccessUnlessGranted(BookingVoter::HANDLE, $booking);

        return $this->render('booking/booking_confirmation.html.twig', [
            'booking' => $booking,
        ] + $layoutResolver->viewContext());
    }
}
