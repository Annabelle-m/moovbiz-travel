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
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use App\Shared\Constant\CsrfToken;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::ADMIN)]
class BookingAdminController extends AbstractController
{
    // =============================
    // APPROUVER UNE RÉSERVATION
    // =============================
    #[Route(path: '/{id}/approve', name: Routes::BOOKING_APPROVE, methods: ['POST'])]
    public function approve(Booking $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw $this->createAccessDeniedException();
        }

        $booking->setStatus(Status::APPROVED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash(type: FlashType::SUCCESS, message: 'Réservation acceptée.');

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, [
            'id' => $booking->getId(),
        ]);
    }

    // =============================
    // REJETER UNE RÉSERVATION
    // =============================
    #[Route(path: '/{id}/reject', name: Routes::BOOKING_REJECT, methods: ['POST'])]
    public function reject(Booking $booking, EntityManagerInterface $em): Response
    {
        if ($booking->getStatus() !== Status::PENDING) {
            throw $this->createAccessDeniedException();
        }

        $booking->setStatus(Status::REJECTED);
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash(type: FlashType::SUCCESS, message: 'Réservation rejetée.');

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, [
            'id' => $booking->getId(),
        ]);
    }

    // =============================
    // AFFICHER LA PAGE D’ANNULATION
    // =============================
    #[Route(path: '/{id}/delete', name: Routes::BOOKING_DELETE_FORM, methods: ['POST'])]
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
    #[Route(path: '/{id}/delete/confirm', name: Routes::BOOKING_DELETE, methods: ['POST'])]
    public function delete(
        Booking $booking,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if (
            !$this->isCsrfTokenValid(
                CsrfToken::deleteEntity($booking->getId()),
                $request->request->get(CsrfToken::FORM_FIELD)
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

        $this->addFlash(type: FlashType::DANGER, message: 'Votre réservation est bien annulée.');

        return $this->redirectToRoute(route: Routes::BOOKING_CONFIRMATION, parameters: [
            'id' => $booking->getId(),
        ]);
    }
}
