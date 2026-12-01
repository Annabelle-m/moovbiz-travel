<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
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
        /** @var User $user */
        $user = $this->getUser();

        // Only the traveller (or an admin) can trigger the e-mails of a booking.
        if ($booking->getUser() !== $user && !$this->isGranted(Role::ADMIN)) {
            throw $this->createAccessDeniedException();
        }

        $notifier->notify($booking);

        return new Response('Emails envoyés avec succès');
    }
}
