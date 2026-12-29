<?php

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

/** Plays Duffel and Stripe in the tests, with the shape of their documented answers. */
final class FakeApis
{
    public const CHECKOUT_URL = 'https://checkout.stripe.com/c/pay/cs_test_1';

    public static string $price = '100.00';
    public static bool $paid = false;
    public static bool $down = false;
    public static bool $orderFails = false;
    public static int $refunds = 0;
    public static int $cancellations = 0;
    /** @var array<string, mixed> what Stripe remembers of the payment page */
    private static array $session = [];

    public static function reset(string $price): void
    {
        self::$price = $price;
        self::$paid = self::$down = self::$orderFails = false;
        self::$refunds = self::$cancellations = 0;
        self::$session = [];
    }

    /** @param array<string, mixed> $options */
    public function __invoke(string $method, string $url, array $options): MockResponse
    {
        if (self::$down) {
            return new MockResponse('', ['error' => 'host unreachable']);
        }
        $path = $method . ' ' . parse_url($url, PHP_URL_HOST) . parse_url($url, PHP_URL_PATH);
        $body = (string) ($options['body'] ?? '');

        return match (true) {
            $path === 'POST api.duffel.com/air/offer_requests' => $this->offers(json_decode($body, true)['data']),
            $path === 'POST api.duffel.com/air/orders' => $this->order(json_decode($body, true)['data']),
            $path === 'POST api.duffel.com/air/order_cancellations' => $this->json(['data' => ['id' => 'ore_1']], 201),
            $path === 'POST api.duffel.com/air/order_cancellations/ore_1/actions/confirm' => $this->count(self::$cancellations, ['data' => ['id' => 'ore_1']]),
            $path === 'POST api.stripe.com/v1/checkout/sessions' => $this->openSession($body),
            $path === 'GET api.stripe.com/v1/checkout/sessions/cs_test_1' => $this->json(self::$session + [
                'payment_status' => self::$paid ? 'paid' : 'unpaid', 'status' => self::$paid ? 'complete' : 'open',
                'payment_intent' => self::$paid ? 'pi_1' : null,
            ]),
            $path === 'POST api.stripe.com/v1/checkout/sessions/cs_test_1/expire' => $this->json(['status' => 'expired']),
            $path === 'POST api.stripe.com/v1/refunds' => $this->count(self::$refunds, ['status' => 'succeeded']),
            default => throw new \LogicException("Unexpected request: $path"),
        };
    }

    /** @param array<string, mixed> $search */
    private function offers(array $search): MockResponse
    {
        $slices = array_map(static fn (array $slice, int $i): array => ['segments' => [[
            'departing_at' => $slice['departure_date'] . 'T10:00:00', 'arriving_at' => $slice['departure_date'] . 'T12:05:00',
            'marketing_carrier' => ['iata_code' => 'ZZ', 'name' => 'Duffel Airways'], 'marketing_carrier_flight_number' => (string) (100 + $i),
        ]]], $search['slices'], array_keys($search['slices']));

        return $this->json(['data' => ['offers' => [[
            'id' => 'off_1', 'live_mode' => false, 'total_currency' => 'EUR', 'total_amount' => self::$price,
            'passengers' => [['id' => 'pas_1']], 'passenger_identity_documents_required' => false, 'slices' => $slices,
        ]]]], 201);
    }

    /** @param array<string, mixed> $order */
    private function order(array $order): MockResponse
    {
        if (self::$orderFails || $order['payments'][0]['amount'] !== self::$price || $order['passengers'][0]['phone_number'] !== '+33612345678') {
            return $this->json(['errors' => [['code' => 'offer_no_longer_available']]], 422);
        }

        return $this->json(['data' => ['id' => 'ord_1', 'booking_reference' => 'PNR123']], 201);
    }

    private function openSession(string $body): MockResponse
    {
        parse_str($body, $form);
        self::$session = [
            'id' => 'cs_test_1', 'url' => self::CHECKOUT_URL, 'livemode' => false,
            'client_reference_id' => $form['client_reference_id'], 'currency' => $form['line_items'][0]['price_data']['currency'],
            'amount_total' => (int) $form['line_items'][0]['price_data']['unit_amount'],
        ];

        return $this->json(self::$session + ['payment_status' => 'unpaid', 'status' => 'open']);
    }

    /** @param array<string, mixed> $body */
    private function count(int &$counter, array $body): MockResponse
    {
        ++$counter;

        return $this->json($body);
    }

    /** @param array<string, mixed> $body */
    private function json(array $body, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($body), ['http_code' => $status, 'response_headers' => ['content-type' => 'application/json']]);
    }
}
