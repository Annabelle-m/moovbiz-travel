<?php

namespace App\Tests\Unit;

use App\Booking\Enum\TripType;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Travel\Model\TravelCriteria;
use App\Travel\Service\PlaceCatalog;
use App\Travel\Service\SimulatedProvider;
use PHPUnit\Framework\TestCase;

final class SimulatedProviderTest extends TestCase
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

    public function testHotelPriceCountsTheNightsAndCarPriceTheDays(): void
    {
        foreach ([[TripType::HOTEL, 1, 3], [TripType::CAR, 2, 4]] as [$type, $short, $long]) {
            $one = $this->search('Rome', 'Rome', '+30 days', '+31 days', $type);
            $three = $this->search('Rome', 'Rome', '+30 days', '+33 days', $type);
            self::assertCount(6, $one);
            self::assertEqualsWithDelta((float) $one[0]->amount / $short, (float) $three[0]->amount / $long, 0.001);
        }
    }

    public function testHotelStayLastsAtLeastOneNight(): void
    {
        $this->expectException(InvalidBookingRequestException::class);
        $this->search('Rome', 'Rome', '+30 days', '+30 days', TripType::HOTEL);
    }

    /** @return list<\App\Travel\Model\TravelOffer> */
    private function search(string $from, string $to, string $departure, ?string $return = null, TripType $type = TripType::FLIGHT): array
    {
        $places = new PlaceCatalog();

        return (new SimulatedProvider())->search(new TravelCriteria(
            $type,
            $places->resolve($type, $from),
            $places->resolve($type, $to),
            new \DateTimeImmutable("$departure midnight"),
            $return ? new \DateTimeImmutable("$return midnight") : null,
            $type->classes()[0],
        ));
    }
}
