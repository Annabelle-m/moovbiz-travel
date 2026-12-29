<?php

namespace App\Payment\Service;

use App\Booking\Entity\Booking;
use App\Payment\Model\PaymentSession;
use App\Shared\Constant\Routes;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Built-in fake bank: a page with test cards to pick. Works offline, never asks for a card number. */
final class DemoPaymentGateway implements PaymentGateway
{
    public const NAME = 'demo';
    /** Card id => [label, accepted]. */
    public const CARDS = [
        'accepted' => ['Carte de test qui accepte le paiement', true],
        'refused' => ['Carte de test refusée par la banque', false],
    ];

    private const OPEN_PREFIX = 'demo_open_';
    private const PAID_PREFIX = 'demo_paid_';

    public function __construct(private readonly UrlGeneratorInterface $urls)
    {
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function start(Booking $booking, string $returnUrl, string $cancelUrl): PaymentSession
    {
        return new PaymentSession(
            self::OPEN_PREFIX . bin2hex(random_bytes(12)),
            $this->urls->generate(Routes::BOOKING_PAYMENT_DEMO, ['id' => $booking->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
        );
    }

    public function isOpen(Booking $booking): bool
    {
        return $booking->isPayable()
            && $booking->getPaymentGateway() === self::NAME
            && str_starts_with((string) $booking->getPaymentReference(), self::OPEN_PREFIX);
    }

    /** Plays the bank: records the payment when the chosen card is an accepted one. */
    public function charge(Booking $booking, string $card): bool
    {
        if (!$this->isOpen($booking) || !(self::CARDS[$card][1] ?? false)) {
            return false;
        }
        $booking->setPayment(self::NAME, self::PAID_PREFIX . substr($booking->getPaymentReference(), strlen(self::OPEN_PREFIX)));

        return true;
    }

    public function isPaid(Booking $booking): bool
    {
        return str_starts_with((string) $booking->getPaymentReference(), self::PAID_PREFIX);
    }

    public function close(Booking $booking): void
    {
    }

    public function refund(Booking $booking): void
    {
    }
}
