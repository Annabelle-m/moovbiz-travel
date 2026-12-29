<?php

namespace App\Booking\Service;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

/** Sends the e-mails that follow a booking: confirmation, ticket, or "pending" notices to the traveller and referent admin. */
final class BookingNotifier
{
    private const TEMPLATE_CONFIRMATION = 'emails/booking_confirmation.html.twig';
    private const TEMPLATE_TICKET = 'emails/booking_ticket.html.twig';
    private const TEMPLATE_PENDING_USER = 'emails/booking_pending_user.html.twig';
    private const TEMPLATE_PENDING_ADMIN = 'emails/booking_pending_admin.html.twig';

    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly string $mailerFrom,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function notify(Booking $booking): void
    {
        $traveller = $booking->getUser();

        if ($booking->getStatus() === Status::APPROVED) {
            $this->send($traveller->getEmail(), 'Confirmation de votre réservation', self::TEMPLATE_CONFIRMATION, $booking);
        }

        if ($booking->getStatus() === Status::PENDING) {
            $this->send($traveller->getEmail(), 'Votre réservation est en attente de validation', self::TEMPLATE_PENDING_USER, $booking);

            $referent = $traveller->getReferentAdmin();
            if ($referent) {
                $this->send($referent->getEmail(), 'Nouvelle réservation à valider', self::TEMPLATE_PENDING_ADMIN, $booking);
            }
        }
    }

    public function notifyTicket(Booking $booking): void
    {
        $this->send($booking->getUser()->getEmail(), sprintf('Votre %s %s', $booking->getType()->document(), $booking->getTicketReference()), self::TEMPLATE_TICKET, $booking);
    }

    private function send(string $to, string $subject, string $template, Booking $booking): void
    {
        try {
            $this->mailer->send(
                (new Email())
                    ->from($this->mailerFrom)
                    ->to($to)
                    ->subject($subject)
                    ->html($this->twig->render($template, ['booking' => $booking, 'user' => $booking->getUser()]))
            );
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Booking e-mail not sent', ['booking' => $booking->getId(), 'exception' => $e]);
        }
    }
}
