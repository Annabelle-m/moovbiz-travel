<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Security\BookingVoter;
use App\Booking\Service\BookingNotifier;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(Role::CONSULTANT)]
class BookingEmailController extends AbstractController
{
    #[Route(path: '/{id}/send-emails', name: Routes::BOOKING_SEND_EMAILS, methods: ['GET'])]
    public function sendEmails(Booking $booking, BookingNotifier $notifier): Response
    {
        $this->denyAccessUnlessGranted(BookingVoter::HANDLE, $booking);

        $notifier->notify($booking);

        return new Response('Emails envoyés avec succès');
    }
}
