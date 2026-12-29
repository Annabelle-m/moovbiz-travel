<?php

namespace App\Travel\Service;

use App\Booking\Entity\Booking;
use App\Booking\Enum\TripType;
use App\Travel\Exception\ProviderException;
use App\Travel\Model\TravelCriteria;
use App\Travel\Model\Segment;
use App\Travel\Model\TravelOffer;
use App\Travel\Model\Ticket;
use App\Travel\Model\Traveller;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Duffel flights API, in test mode only: a live token is ignored, so no real ticket can ever be bought.
 *
 * @see https://duffel.com/docs/api
 */
final class DuffelFlightProvider implements TravelProvider
{
    public const NAME = 'duffel';

    private const BASE_URL = 'https://api.duffel.com/air/';
    private const TEST_TOKEN_PREFIX = 'duffel_test_';
    private const CABINS = ['Économique' => 'economy', 'Premium' => 'premium_economy', 'Affaires' => 'business'];
    private const CURRENCY = 'EUR';
    private const MAX_OFFERS = 20;
    /** Duffel waits this long for the airlines (milliseconds); our own timeout is longer (seconds). */
    private const SUPPLIER_TIMEOUT = 15000;
    private const HTTP_TIMEOUT = 25;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly PlaceCatalog $places,
        #[Autowire('%env(DUFFEL_TOKEN)%')] private readonly string $token,
    ) {
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function isConfigured(): bool
    {
        return str_starts_with($this->token, self::TEST_TOKEN_PREFIX);
    }

    public function search(TravelCriteria $criteria): array
    {
        return array_slice($this->offers($criteria), 0, self::MAX_OFFERS);
    }

    public function refresh(Booking $booking): TravelOffer
    {
        $criteria = new TravelCriteria(
            TripType::FLIGHT,
            $this->places->resolve(TripType::FLIGHT, (string) $booking->getDepartureCity()),
            $this->places->resolve(TripType::FLIGHT, (string) $booking->getArrivalCity()),
            $booking->getDepartureDate(),
            $booking->getReturnDate(),
            (string) $booking->getTravelClass(),
        );

        foreach ($this->offers($criteria) as $offer) { // cheapest first
            if ($offer->outbound->reference === $booking->getOutboundFlightNumber()
                && $offer->inbound?->reference === $booking->getInboundFlightNumber()) {
                return $offer;
            }
        }

        throw new ProviderException('Ces vols ne sont plus proposés par la compagnie.');
    }

    public function issue(TravelOffer $offer, Traveller $traveller): Ticket
    {
        $order = $this->request('POST', 'orders', ['data' => [
            'type' => 'instant',
            'selected_offers' => [$offer->id],
            'payments' => [['type' => 'balance', 'currency' => self::CURRENCY, 'amount' => $offer->amount]],
            'passengers' => [[
                'id' => $offer->passengerId,
                'title' => $traveller->title,
                'gender' => $traveller->title === 'mr' ? 'm' : 'f',
                'given_name' => $traveller->firstName,
                'family_name' => $traveller->lastName,
                'born_on' => $traveller->birthDate,
                'email' => $traveller->email,
                'phone_number' => $traveller->phone,
            ]],
        ]]);
        if (empty($order['id']) || empty($order['booking_reference'])) {
            throw new ProviderException('La compagnie n’a pas confirmé la commande.');
        }

        return new Ticket((string) $order['booking_reference'], (string) $order['id']);
    }

    public function cancel(string $orderId): void
    {
        $cancellation = $this->request('POST', 'order_cancellations', ['data' => ['order_id' => $orderId]]);
        if (empty($cancellation['id'])) {
            throw new ProviderException('La compagnie n’a pas accepté l’annulation.');
        }
        $this->request('POST', sprintf('order_cancellations/%s/actions/confirm', rawurlencode((string) $cancellation['id'])));
    }

    /** @return list<TravelOffer> cheapest first */
    private function offers(TravelCriteria $criteria): array
    {
        $slice = static fn (string $from, string $to, \DateTimeImmutable $date): array
            => ['origin' => $from, 'destination' => $to, 'departure_date' => $date->format('Y-m-d')];
        $slices = [$slice($criteria->origin->code, $criteria->destination->code, $criteria->departure)];
        if ($criteria->return) {
            $slices[] = $slice($criteria->destination->code, $criteria->origin->code, $criteria->return);
        }

        $result = $this->request('POST', 'offer_requests?return_offers=true&supplier_timeout=' . self::SUPPLIER_TIMEOUT, ['data' => [
            'slices' => $slices,
            'passengers' => [['type' => 'adult']],
            'cabin_class' => self::CABINS[$criteria->travelClass],
            'max_connections' => 1,
        ]]);

        $raw = $result['offers'] ?? [];
        $usable = array_filter($raw, static fn (array $offer): bool => ($offer['live_mode'] ?? true) === false
            && ($offer['total_currency'] ?? null) === self::CURRENCY
            && !($offer['passenger_identity_documents_required'] ?? false)
            && count($offer['slices'] ?? []) === count($slices));
        if ($raw && !$usable) {
            throw new ProviderException('Aucune offre Duffel exploitable : le compte doit être en mode test et en euros.');
        }
        usort($usable, static fn (array $a, array $b): int => (float) $a['total_amount'] <=> (float) $b['total_amount']);

        return array_map($this->toOffer(...), $usable);
    }

    /** @param array<string, mixed> $offer */
    private function toOffer(array $offer): TravelOffer
    {
        return new TravelOffer(
            $offer['id'],
            self::NAME,
            $offer['total_amount'],
            $this->toLeg($offer['slices'][0]),
            isset($offer['slices'][1]) ? $this->toLeg($offer['slices'][1]) : null,
            $offer['passengers'][0]['id'] ?? null,
        );
    }

    /** @param array<string, mixed> $slice */
    private function toLeg(array $slice): Segment
    {
        $segments = $slice['segments'];
        $numbers = array_map(
            static fn (array $segment): string => $segment['marketing_carrier']['iata_code'] . $segment['marketing_carrier_flight_number'],
            $segments
        );

        return new Segment(
            mb_substr($segments[0]['marketing_carrier']['name'], 0, 50),
            implode(' + ', $numbers),
            new \DateTimeImmutable($segments[0]['departing_at']),
            new \DateTimeImmutable($segments[count($segments) - 1]['arriving_at']),
            count($segments) - 1,
        );
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed> content of "data"
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        if (!$this->isConfigured()) {
            throw new ProviderException('Aucun jeton de test Duffel n’est configuré.');
        }

        try {
            $response = $this->httpClient->request($method, self::BASE_URL . $path, [
                'auth_bearer' => $this->token,
                'headers' => ['Duffel-Version' => 'v2', 'Accept' => 'application/json'],
                'timeout' => self::HTTP_TIMEOUT,
            ] + ($body !== null ? ['json' => $body] : []));
            $status = $response->getStatusCode();
            $content = $response->toArray(false);
        } catch (ExceptionInterface $e) {
            throw new ProviderException('Duffel ne répond pas.', previous: $e);
        }

        if ($status >= 300) {
            // Error codes only: messages may repeat the traveller's data.
            $codes = implode(', ', array_column($content['errors'] ?? [], 'code'));
            throw new ProviderException(sprintf('Duffel a refusé la demande (HTTP %d%s).', $status, $codes ? " : $codes" : ''));
        }

        return $content['data'] ?? [];
    }
}
