<?php

namespace App\Payment\Service;

use App\Booking\Entity\Booking;
use App\Payment\Exception\PaymentException;
use App\Payment\Model\PaymentSession;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Stripe Checkout, in test mode only: a live key is ignored, so no real card can ever be charged.
 * Card numbers are typed on Stripe's page and never reach this application.
 *
 * @see https://docs.stripe.com/api/checkout/sessions
 */
final class StripePaymentGateway implements PaymentGateway
{
    public const NAME = 'stripe';

    private const BASE_URL = 'https://api.stripe.com/v1/';
    private const TEST_KEY_PREFIX = 'sk_test_';
    private const CURRENCY = 'eur';
    private const HTTP_TIMEOUT = 15;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(STRIPE_SECRET_KEY)%')] private readonly string $secretKey,
    ) {
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function isConfigured(): bool
    {
        return str_starts_with($this->secretKey, self::TEST_KEY_PREFIX);
    }

    public function start(Booking $booking, string $returnUrl, string $cancelUrl): PaymentSession
    {
        $session = $this->request('POST', 'checkout/sessions', [
            'mode' => 'payment',
            'locale' => 'fr',
            'client_reference_id' => $this->clientReference($booking),
            'customer_email' => $booking->getTraveller()['email'] ?? $booking->getUser()->getEmail(),
            'success_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => self::CURRENCY,
                    'unit_amount' => $this->cents($booking),
                    'product_data' => ['name' => sprintf('Vol %s – %s', $booking->getDepartureCity(), $booking->getArrivalCity())],
                ],
            ]],
        ]);
        if (empty($session['id']) || empty($session['url'])) {
            throw new PaymentException('La page de paiement n’a pas pu être ouverte. Réessayez plus tard.');
        }

        return new PaymentSession($session['id'], $session['url']);
    }

    public function isPaid(Booking $booking): bool
    {
        $session = $this->session($booking);
        if (($session['payment_status'] ?? null) !== 'paid') {
            return false;
        }

        if (($session['livemode'] ?? true) !== false
            || ($session['client_reference_id'] ?? null) !== $this->clientReference($booking)
            || ($session['amount_total'] ?? null) !== $this->cents($booking)
            || ($session['currency'] ?? null) !== self::CURRENCY) {
            $this->logger->critical('Stripe payment does not match the booking', ['booking' => $booking->getId()]);
            throw new PaymentException('Le paiement reçu ne correspond pas à cette réservation. Contactez votre administrateur.');
        }

        return true;
    }

    public function close(Booking $booking): void
    {
        if (($this->session($booking)['status'] ?? null) === 'open') {
            $this->request('POST', $this->sessionPath($booking) . '/expire');
        }
    }

    public function refund(Booking $booking): void
    {
        $paymentIntent = $this->session($booking)['payment_intent'] ?? null;
        if (!is_string($paymentIntent)) {
            throw new PaymentException('Le paiement à rembourser est introuvable chez Stripe.');
        }
        // The key makes a repeated call harmless: Stripe refunds once.
        $refund = $this->request('POST', 'refunds', ['payment_intent' => $paymentIntent], 'refund-' . $paymentIntent);
        if (in_array($refund['status'] ?? null, ['failed', 'canceled', null], true)) {
            throw new PaymentException('Stripe a refusé le remboursement.');
        }
    }

    private function clientReference(Booking $booking): string
    {
        return 'booking-' . $booking->getId();
    }

    private function cents(Booking $booking): int
    {
        return (int) round((float) $booking->getAmount() * 100);
    }

    private function sessionPath(Booking $booking): string
    {
        return 'checkout/sessions/' . rawurlencode((string) $booking->getPaymentReference());
    }

    /** @return array<string, mixed> */
    private function session(Booking $booking): array
    {
        return $this->request('GET', $this->sessionPath($booking));
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $body = [], ?string $idempotencyKey = null): array
    {
        if (!$this->isConfigured()) {
            throw new PaymentException('Le paiement Stripe n’est pas configuré.');
        }

        try {
            $response = $this->httpClient->request($method, self::BASE_URL . $path, [
                'auth_basic' => [$this->secretKey, ''],
                'headers' => $idempotencyKey ? ['Idempotency-Key' => $idempotencyKey] : [],
                'timeout' => self::HTTP_TIMEOUT,
            ] + ($body ? ['body' => $body] : []));
            $status = $response->getStatusCode();
            $content = $response->toArray(false);
        } catch (ExceptionInterface $e) {
            $this->logger->error('Stripe does not answer', ['exception' => $e]);
            throw new PaymentException('Le service de paiement ne répond pas. Réessayez plus tard.', previous: $e);
        }

        if ($status >= 300) {
            $this->logger->error('Stripe refused a request', ['status' => $status, 'code' => $content['error']['code'] ?? null]);
            throw new PaymentException('Le service de paiement a refusé la demande. Réessayez plus tard.');
        }

        return $content;
    }
}
