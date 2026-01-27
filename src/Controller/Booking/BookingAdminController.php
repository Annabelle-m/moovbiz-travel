<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_ADMIN')]
class BookingAdminController extends AbstractController
{
    // =============================
    // APPROUVER UNE RÉSERVATION
    // =============================
    #[Route('/{id}/approve', name: 'booking_approve', methods: ['POST'])]
    public function approve(Booking $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw $this->createAccessDeniedException();
        }

        $booking->setStatus(Status::APPROVED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash('success', 'Réservation acceptée.');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }

    // =============================
    // REJETER UNE RÉSERVATION
    // =============================
    #[Route('/{id}/reject', name: 'booking_reject', methods: ['POST'])]
    public function reject(Booking $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw $this->createAccessDeniedException();
        }

        $booking->setStatus(Status::REJECTED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash('success', 'Réservation rejetée.');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }

    // =============================
    // AFFICHER LA PAGE D’ANNULATION
    // =============================
    #[Route('/{id}/delete', name: 'booking_delete_form', methods: ['GET'])]
    public function deleteForm(Booking $booking): Response
    {
        if ($booking->getStatus() !== Status::APPROVED) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('booking/booking_delete_form.html.twig', [
            'layout'  => 'dashboard/admin/dashboard_layout.html.twig',
            'booking' => $booking,
        ]);
    }

    // =============================
    // CONFIRMER L’ANNULATION
    // =============================
    #[Route('/{id}/delete/confirm', name: 'booking_delete', methods: ['POST'])]
    public function delete(
        Booking $booking,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid(
            'delete' . $booking->getId(),
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('CSRF invalide');
        }

        if ($booking->getStatus() !== Status::APPROVED) {
            throw $this->createAccessDeniedException('Statut invalide');
        }

        $booking->setStatus(Status::CANCELLED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash('danger', 'Votre réservation est bien annulée.');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }
}
