<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

#[Route(path: '/booking')]
#[IsGranted(Role::CONSULTANT)]
class BookingEmailController extends AbstractController
{
    #[Route(path: '/{id}/send-emails', name: Routes::BOOKING_SEND_EMAILS, methods: ['GET'])]
    public function sendEmails(
        Booking $booking,
        MailerInterface $mailer
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        // Sécurité : la réservation appartient à l'utilisateur
        if ($booking->getUser() !== $user && !$this->isGranted(Role::ADMIN)) {
            throw $this->createAccessDeniedException();
        }

        /*
        ==========================
        STATUT APPROVED
        → email au client
        ==========================
        */
        if ($booking->getStatus() === Status::APPROVED) {

            $email = (new Email())
                ->from('noreply@mbt.fr')
                ->to($booking->getUser()->getEmail())
                ->subject('Confirmation de votre réservation')
                ->html(
                    $this->renderView('emails/booking_confirmation.html.twig', [
                        'booking' => $booking,
                        'user'    => $booking->getUser(),
                    ])
                );

            $mailer->send($email);
        }

        /*
        ==========================
        STATUT PENDING
        → email au client
        → email à l’admin référent
        ==========================
        */
        if ($booking->getStatus() === Status::PENDING) {

            // ---- Email au client ----
            $clientEmail = (new Email())
                ->from('noreply@mbt.fr')
                ->to($booking->getUser()->getEmail())
                ->subject('Votre réservation est en attente de validation')
                ->html(
                    $this->renderView('emails/booking_pending_user.html.twig', [
                        'booking' => $booking,
                        'user'    => $booking->getUser(),
                    ])
                );

            $mailer->send($clientEmail);

            // ---- Email à l’admin référent ----
            $adminReferent = $booking->getUser()->getReferentAdmin();

            if ($adminReferent) {
                $adminEmail = (new Email())
                    ->from('noreply@mbt.fr')
                    ->to($adminReferent->getEmail())
                    ->subject('Nouvelle réservation à valider')
                    ->html(
                        $this->renderView('emails/booking_pending_admin.html.twig', [
                            'booking' => $booking,
                        ])
                    );

                $mailer->send($adminEmail);
            }
        }

        return new Response('Emails envoyés avec succès');

        //return $this->render('booking/email_sent.html.twig', ['booking' => $booking ]);
    }
}
