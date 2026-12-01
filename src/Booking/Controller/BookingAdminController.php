<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: 'ROLE_ADMIN')]
class BookingAdminController extends AbstractController
{
    // =============================
    // APPROUVER UNE RÉSERVATION
    // =============================
    #[Route(path: '/{id}/approve', name: 'booking_approve', methods: ['POST'])]
    public function approve(Booking $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw $this->createAccessDeniedException();
        }

        $booking->setStatus(Status::APPROVED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash(type: 'success', message: 'Réservation acceptée.');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }

    // =============================
    // REJETER UNE RÉSERVATION
    // =============================
    #[Route(path: '/{id}/reject', name: 'booking_reject', methods: ['POST'])]
    public function reject(Booking $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw $this->createAccessDeniedException();
        }

        $booking->setStatus(Status::REJECTED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash(type: 'success', message: 'Réservation rejetée.');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }

    // =============================
    // AFFICHER LA PAGE D’ANNULATION
    // =============================
    #[Route(path: '/{id}/delete', name: 'booking_delete_form', methods: ['POST'])]
    public function deleteForm(Booking $booking): Response
    {
        if (!in_array($booking->getStatus(), [Status::PENDING, Status::APPROVED], true)) {
            throw $this->createAccessDeniedException();
        }

        return $this->render(view: 'booking/booking_delete_form.html.twig', parameters: [
            'layout' => 'dashboard/admin/dashboard_layout.html.twig',
            'booking' => $booking,
        ]);
    }

    // =============================
    // CONFIRMER L’ANNULATION
    // =============================
    #[Route(path: '/{id}/delete/confirm', name: 'booking_delete', methods: ['POST'])]
    public function delete(
        Booking $booking,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (
            !$this->isCsrfTokenValid(
                'delete' . $booking->getId(),
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('CSRF invalide');
        }

        if ($booking->getStatus() !== Status::APPROVED) {
            throw $this->createAccessDeniedException('Statut invalide');
        }

        $booking->setStatus(Status::CANCELLED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash(type: 'danger', message: 'Votre réservation est bien annulée.');

        return $this->redirectToRoute(route: 'booking_confirmation', parameters: [
            'id' => $booking->getId(),
        ]);
    }
}
