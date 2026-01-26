<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_CONSULTANT')]
class BookingConfirmationController extends AbstractController
{
    #[Route('/booking/{id}/confirmation', name: 'booking_confirmation')]
    public function bookingConfirmation(
        Booking $booking,
        EntityManagerInterface $em,
        MailerInterface $mailer
    ): Response {
        // ===== Sécurité : la réservation doit appartenir à l'utilisateur connecté =====
        if ($booking->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // ===== Gestion du statut selon le rôle =====
        if ($this->isGranted('ROLE_ADMIN')) {
            $booking->setStatus(Status::APPROVED);
        } else {
            $booking->setStatus(Status::PENDING);
        }

        $em->persist($booking);
        $em->flush();

        // ===== Envoi d'email selon le statut =====
        if ($booking->getStatus() === Status::APPROVED) {
            // Email au client
            $email = (new Email())
                ->from('noreply@mbt.fr')
                ->to($booking->getUser()->getEmail())
                ->subject('Confirmation de votre réservation')
                ->html($this->renderView('emails/booking_confirmation.html.twig', [
                    'booking' => $booking,
                    'user' => $booking->getUser(),
                ]));

            $mailer->send($email);
        } elseif ($booking->getStatus() === Status::PENDING) {
            // Email à l'admin référent du profil
            $adminReferent = $booking->getUser()->getReferentAdmin();

            if ($adminReferent) {
                $email = (new Email())
                    ->from('noreply@mbt.fr')
                    ->to($adminReferent->getEmail())
                    ->subject('Nouvelle réservation à valider')
                    ->html($this->renderView('emails/booking_pending_admin.html.twig', [
                        'booking' => $booking
                    ]));

                $mailer->send($email);
            }
        }

        // ===== Affichage confirmation réservation =====
        return $this->render('booking/booking_confirmation.html.twig', [
            'booking' => $booking,
        ]);
    }
}
