<?php

namespace App\Tests\Unit;

use App\Flight\Model\FlightCriteria;
use App\Flight\Service\AirportCatalog;
use App\Flight\Service\SimulatedFlightProvider;
use PHPUnit\Framework\TestCase;

final class SimulatedFlightProviderTest extends TestCase
{
    public function testSameSearchGivesTheSameOffersCheapestFirst(): void
    {
        $offers = $this->search('Paris', 'Rome', '+30 days', '+32 days');

        self::assertNotEmpty($offers);
        self::assertEquals($offers, $this->search('Paris', 'Rome', '+30 days', '+32 days'));
        $prices = array_map(static fn ($offer): float => (float) $offer->amount, $offers);
        $sorted = $prices;
        sort($sorted);
        self::assertSame($sorted, $prices);
    }

    public function testReturnNeverLeavesBeforeTheOutboundLands(): void
    {
        foreach (['Rome', 'New York', 'Sydney'] as $city) {
            foreach ($this->search('Paris', $city, '+30 days', '+30 days') as $offer) {
                self::assertGreaterThan($offer->outbound->arrival, $offer->inbound->departure);
            }
        }
    }

    public function testArrivalIsGivenInLocalTime(): void
    {
        $leg = $this->search('Paris', 'New York', '+30 days')[0]->outbound;

        // About 8 hours in the air, 5 or 6 hours of time difference.
        self::assertLessThan(4, ($leg->arrival->getTimestamp() - $leg->departure->getTimestamp()) / 3600);
    }

    /** @return list<\App\Flight\Model\FlightOffer> */
    private function search(string $from, string $to, string $departure, ?string $return = null): array
    {
        $airports = new AirportCatalog();

        return (new SimulatedFlightProvider())->search(new FlightCriteria(
            $airports->resolve($from),
            $airports->resolve($to),
            new \DateTimeImmutable("$departure midnight"),
            $return ? new \DateTimeImmutable("$return midnight") : null,
            'Économique',
        ));
    }
}
