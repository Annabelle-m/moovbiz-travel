<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Service\BookingNotifier;
use App\Booking\Exception\InvalidBookingTransitionException;
use App\Booking\Service\BookingWorkflowService;
use App\Payment\Exception\PaymentException;
use App\Shared\Constant\CsrfToken;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::ADMIN)]
class BookingAdminController extends AbstractController
{
    public function __construct(
        private readonly BookingWorkflowService $workflow,
        private readonly BookingNotifier $notifier,
    ) {
    }

    #[Route(path: '/{id}/approve', name: Routes::BOOKING_APPROVE, methods: ['POST'])]
    public function approve(Booking $booking, Request $request): Response
    {
        $this->assertSameCompany($booking);
        $this->assertDecisionToken($booking, $request);

        try {
            $this->workflow->approve($booking);
        } catch (InvalidBookingTransitionException) {
            throw $this->createAccessDeniedException();
        }
        $this->notifier->notify($booking);
        $this->addFlash(FlashType::SUCCESS, 'Réservation acceptée.');

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
    }

    #[Route(path: '/{id}/reject', name: Routes::BOOKING_REJECT, methods: ['POST'])]
    public function reject(Booking $booking, Request $request): Response
    {
        $this->assertSameCompany($booking);
        $this->assertDecisionToken($booking, $request);

        try {
            $this->workflow->reject($booking);
        } catch (InvalidBookingTransitionException) {
            throw $this->createAccessDeniedException();
        }
        $this->addFlash(FlashType::SUCCESS, 'Réservation rejetée.');

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
    }

    /** Confirmation page shown before cancelling. */
    #[Route(path: '/{id}/delete', name: Routes::BOOKING_DELETE_FORM, methods: ['GET', 'POST'])]
    public function deleteForm(Booking $booking, LayoutResolver $layoutResolver): Response
    {
        $this->assertSameCompany($booking);

        if (!$this->workflow->canBeCancelled($booking)) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('booking/booking_delete_form.html.twig', $layoutResolver->viewContext() + [
            'booking' => $booking,
        ]);
    }

    #[Route(path: '/{id}/delete/confirm', name: Routes::BOOKING_DELETE, methods: ['POST'])]
    public function delete(Booking $booking, Request $request): Response
    {
        $this->assertSameCompany($booking);

        $token = (string) $request->request->get(CsrfToken::FORM_FIELD);
        if (!$this->isCsrfTokenValid(CsrfToken::deleteEntity($booking->getId()), $token)) {
            throw $this->createAccessDeniedException('CSRF invalide');
        }

        try {
            $this->workflow->cancel($booking);
        } catch (InvalidBookingTransitionException) {
            throw $this->createAccessDeniedException('Statut invalide');
        } catch (PaymentException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
        }
        $this->addFlash(FlashType::DANGER, $booking->getRefundedAt() ? 'Réservation annulée, le paiement est remboursé.' : 'La réservation est bien annulée.');

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
    }

    private function assertSameCompany(Booking $booking): void
    {
        /** @var User $admin */
        $admin = $this->getUser();

        if ($booking->getUser() !== $admin && (!$admin->getCompany() || $booking->getUser()->getCompany() !== $admin->getCompany())) {
            throw $this->createAccessDeniedException();
        }
    }

    private function assertDecisionToken(Booking $booking, Request $request): void
    {
        $token = (string) $request->request->get(CsrfToken::FORM_FIELD);

        if (!$this->isCsrfTokenValid(CsrfToken::decision($booking->getId()), $token)) {
            throw $this->createAccessDeniedException('CSRF invalide');
        }
    }
}
