<?php

namespace App\Flight\Service;

use App\Booking\Entity\Booking;
use App\Flight\Model\Airport;
use App\Flight\Model\FlightCriteria;
use App\Flight\Model\FlightLeg;
use App\Flight\Model\FlightOffer;
use App\Flight\Model\Ticket;
use App\Flight\Model\Traveller;

/**
 * Invented flights, used without an API key or when the supplier is down.
 * The same search always gives the same flights; distance, date and class drive the duration and the price.
 */
final class SimulatedFlightProvider implements FlightProvider
{
    public const NAME = 'simulation';

    private const AIRLINES = ['AD' => 'Air Démo', 'SF' => 'SkyFly', 'TE' => 'TransEuropa', 'AL' => 'AirLux'];
    private const CLASS_FACTORS = ['Économique' => 1.0, 'Premium' => 1.8, 'Affaires' => 3.2];
    private const FLIGHTS_PER_DAY = 4;
    private const EARTH_RADIUS_KM = 6371;
    private const REFERENCE_LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function name(): string
    {
        return self::NAME;
    }

    public function search(FlightCriteria $criteria): array
    {
        $outbounds = $this->flights($criteria->origin, $criteria->destination, $criteria->departure, $criteria->travelClass);
        $inbounds = $criteria->return
            ? $this->flights($criteria->destination, $criteria->origin, $criteria->return, $criteria->travelClass)
            : [[null, 0]];

        $offers = [];
        foreach ($outbounds as [$outbound, $outboundPrice]) {
            foreach ($inbounds as [$inbound, $inboundPrice]) {
                // Both times are local to the destination.
                if ($inbound && $inbound->departure < $outbound->arrival->modify('+1 hour')) {
                    continue;
                }
                $id = 'sim_' . substr(sha1(serialize([$outbound, $inbound, $criteria->travelClass])), 0, 20);
                $offers[] = new FlightOffer($id, self::NAME, sprintf('%d.00', $outboundPrice + $inboundPrice), $outbound, $inbound);
            }
        }
        usort($offers, static fn (FlightOffer $a, FlightOffer $b): int => (float) $a->amount <=> (float) $b->amount);

        return $offers;
    }

    public function refresh(Booking $booking): FlightOffer
    {
        $leg = static fn (?string $airline, ?string $number, \DateTimeImmutable $from, \DateTimeImmutable $to): FlightLeg
            => new FlightLeg((string) $airline, (string) $number, $from, $to);

        return new FlightOffer(
            'sim_' . $booking->getId(),
            self::NAME,
            (string) $booking->getAmount(),
            $leg($booking->getOutboundAirline(), $booking->getOutboundFlightNumber(), $booking->getDepartureDate(), $booking->getArrivalDate()),
            $booking->getReturnDate()
                ? $leg($booking->getInboundAirline(), $booking->getInboundFlightNumber(), $booking->getReturnDate(), $booking->getArrivalReturnDate())
                : null,
        );
    }

    public function issue(FlightOffer $offer, Traveller $traveller): Ticket
    {
        $reference = '';
        for ($i = 0; $i < 6; ++$i) {
            $reference .= self::REFERENCE_LETTERS[random_int(0, strlen(self::REFERENCE_LETTERS) - 1)];
        }

        return new Ticket($reference, 'sim_' . bin2hex(random_bytes(8)));
    }

    public function cancel(string $orderId): void
    {
    }

    /** @return list<array{FlightLeg, int}> flights of one day with their price in euros */
    private function flights(Airport $from, Airport $to, \DateTimeImmutable $day, string $travelClass): array
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(crc32($from->code . $to->code . $day->format('Ymd') . $travelClass)));
        $distance = $this->distance($from, $to);
        $minutes = (int) (round((40 + $distance / 820 * 60) / 5) * 5);
        $daysAhead = (int) (new \DateTimeImmutable('today'))->diff($day)->days;
        $basePrice = (40 + $distance * 0.07) * self::CLASS_FACTORS[$travelClass] * ($daysAhead < 7 ? 1.4 : ($daysAhead < 21 ? 1.15 : 1));

        $flights = [];
        for ($i = 0; $i < self::FLIGHTS_PER_DAY; ++$i) {
            // One flight in each 4-hour slot between 6:00 and 22:00.
            $departure = (new \DateTimeImmutable($day->format('Y-m-d') . ' 06:00', new \DateTimeZone($from->timezone)))
                ->modify(sprintf('+%d minutes', $i * 240 + $random->getInt(0, 40) * 5));
            $arrival = $departure->modify("+$minutes minutes")->setTimezone(new \DateTimeZone($to->timezone));
            $code = array_keys(self::AIRLINES)[$random->getInt(0, count(self::AIRLINES) - 1)];
            $number = $code . $random->getInt(100, 999);
            $price = (int) round($basePrice * $random->getInt(85, 135) / 100);

            if ($departure > new \DateTimeImmutable('+1 hour')) {
                $flights[] = [new FlightLeg(self::AIRLINES[$code], $number, $this->local($departure), $this->local($arrival)), $price];
            }
        }

        return $flights;
    }

    /** Keeps the clock time of the airport and drops its time zone, like airline APIs do. */
    private function local(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date->format('Y-m-d H:i'));
    }

    private function distance(Airport $a, Airport $b): float
    {
        $latitude = deg2rad($b->latitude - $a->latitude);
        $longitude = deg2rad($b->longitude - $a->longitude);
        $h = sin($latitude / 2) ** 2 + cos(deg2rad($a->latitude)) * cos(deg2rad($b->latitude)) * sin($longitude / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(sqrt($h));
    }
}
