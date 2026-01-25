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


        // ===== Affichage confirmation réservation =====
        return $this->render('booking/booking_confirmation.html.twig', [
            'booking' => $booking,
        ]);
    }
}
