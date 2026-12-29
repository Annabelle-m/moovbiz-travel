<?php

namespace App\Payment\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Repository\BookingRepository;
use App\Booking\Security\BookingVoter;
use App\Travel\Model\Traveller;
use App\Payment\Exception\PaymentException;
use App\Payment\Service\BookingPaymentService;
use App\Payment\Service\DemoPaymentGateway;
use App\Payment\Service\PaymentGateways;
use App\Shared\Constant\CsrfToken;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Traveller details, payment (test money only), then the ticket. */
#[Route(path: '/booking/{id}/payment', requirements: ['id' => '\d+'])]
#[IsGranted(BookingVoter::HANDLE, subject: 'booking')]
class BookingPaymentController extends AbstractController
{
    public function __construct(
        private readonly BookingPaymentService $payments,
        private readonly LayoutResolver $layoutResolver,
    ) {
    }

    #[Route(path: '', name: Routes::BOOKING_PAYMENT, methods: ['GET', 'POST'])]
    public function pay(Booking $booking, Request $request, PaymentGateways $gateways): Response
    {
        if (!$booking->isPayable()) {
            return $this->backToBooking($booking);
        }

        $status = Response::HTTP_OK;
        $user = $booking->getUser();
        $values = [
            'title' => '',
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'birthDate' => $user->getBirthDate()?->format('Y-m-d'),
            'email' => $user->getEmail(),
            // Stored as a number, so the leading 0 is lost.
            'phone' => $user->getPhone() ? '0' . $user->getPhone() : '',
        ];

        if ($request->isMethod('POST')) {
            $this->assertToken($booking, $request);
            $values = array_replace($values, array_intersect_key($request->request->all(), $values));
            try {
                return $this->redirect($this->payments->start(
                    $booking,
                    Traveller::fromInput($values),
                    $this->generateUrl(Routes::BOOKING_PAYMENT_RETURN, ['id' => $booking->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                    $this->generateUrl(Routes::BOOKING_PAYMENT, ['id' => $booking->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
                ));
            } catch (InvalidBookingRequestException|PaymentException $e) {
                $this->addFlash(FlashType::ERROR, $e->getMessage());
                if (!$booking->isPayable()) {
                    return $this->backToBooking($booking);
                }
                $status = Response::HTTP_UNPROCESSABLE_ENTITY;
            }
        }

        return $this->render('payment/payment.html.twig', $this->layoutResolver->viewContext() + [
            'booking' => $booking,
            'values' => $values,
            'titles' => Traveller::TITLES,
            'gateway' => $gateways->current()->name(),
        ], new Response(status: $status));
    }

    /** Return address of the payment page. The payment itself is checked with the gateway, not with the URL. */
    #[Route(path: '/return', name: Routes::BOOKING_PAYMENT_RETURN, methods: ['GET'])]
    public function paymentReturn(Booking $booking): Response
    {
        try {
            if ($this->payments->complete($booking)) {
                $this->addFlash(FlashType::SUCCESS, sprintf('Paiement accepté, votre %s est prêt.', $booking->getType()->document()));
            } else {
                $this->addFlash(FlashType::INFO, $booking->isPaid()
                    ? 'Paiement reçu, la confirmation est en cours.'
                    : 'Le paiement n’est pas terminé.');
            }
        } catch (PaymentException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());
        }

        return $this->backToBooking($booking);
    }

    /** The built-in fake bank, used when no Stripe test key is set. */
    #[Route(path: '/demo', name: Routes::BOOKING_PAYMENT_DEMO, methods: ['GET', 'POST'])]
    public function demo(Booking $booking, Request $request, DemoPaymentGateway $gateway, BookingRepository $bookings): Response
    {
        if (!$gateway->isOpen($booking)) {
            return $this->backToBooking($booking);
        }

        $status = Response::HTTP_OK;
        if ($request->isMethod('POST')) {
            $this->assertToken($booking, $request);
            if ($gateway->charge($booking, (string) $request->request->get('card'))) {
                $bookings->save($booking);

                return $this->redirectToRoute(Routes::BOOKING_PAYMENT_RETURN, ['id' => $booking->getId()]);
            }
            $this->addFlash(FlashType::ERROR, 'Paiement refusé par la banque. Aucun montant n’a été débité.');
            $status = Response::HTTP_UNPROCESSABLE_ENTITY;
        }

        return $this->render('payment/demo.html.twig', $this->layoutResolver->viewContext() + [
            'booking' => $booking,
            'cards' => DemoPaymentGateway::CARDS,
        ], new Response(status: $status));
    }

    private function backToBooking(Booking $booking): Response
    {
        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
    }

    private function assertToken(Booking $booking, Request $request): void
    {
        if (!$this->isCsrfTokenValid(CsrfToken::payment($booking->getId()), (string) $request->request->get(CsrfToken::FORM_FIELD))) {
            throw $this->createAccessDeniedException('CSRF invalide');
        }
    }
}
