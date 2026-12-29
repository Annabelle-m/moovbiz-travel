<?php

namespace App\Travel\Service;

use App\Booking\Entity\Booking;
use App\Booking\Enum\TripType;
use App\Travel\Model\Place;
use App\Travel\Model\TravelCriteria;
use App\Travel\Model\Segment;
use App\Travel\Model\TravelOffer;
use App\Travel\Model\Ticket;
use App\Travel\Model\Traveller;

/**
 * Invented offers, used for what has no API yet, without an API key or when the supplier is down.
 * The same search always gives the same offers.
 */
final class SimulatedProvider implements TravelProvider
{
    public const NAME = 'simulation';

    /** Flights and trains: speed (km/h), minutes lost at both ends, base price, price per km, trips a day. */
    private const ROUTES = [
        'flight' => ['speed' => 820, 'overhead' => 40, 'base' => 40, 'perKm' => 0.07, 'perDay' => 4,
            'carriers' => ['AD' => 'Air Démo', 'SF' => 'SkyFly', 'TE' => 'TransEuropa', 'AL' => 'AirLux']],
        'train' => ['speed' => 210, 'overhead' => 20, 'base' => 18, 'perKm' => 0.11, 'perDay' => 4,
            'carriers' => ['RD' => 'Rail Démo', 'EX' => 'EuroExpress']],
    ];
    /** Name, stars, base price of a night. */
    private const HOTELS = [
        ['Auberge du Pont', 2, 62], ['Hôtel de la Gare', 3, 84], ['Hôtel du Parc', 3, 96],
        ['Résidence des Affaires', 4, 128], ['Hôtel Démo Centre', 4, 142], ['Le Grand Hôtel Démo', 5, 235],
    ];
    private const RENTAL_COMPANIES = ['Loc Démo', 'AutoFlex', 'CityDrive'];
    /** Models of each category and base price of a day. */
    private const CARS = [
        'Citadine' => [['Renault Clio', 'Peugeot 208'], 36],
        'Berline' => [['Peugeot 508', 'Skoda Octavia'], 58],
        'SUV' => [['Peugeot 3008', 'Renault Austral'], 74],
    ];
    private const CLASS_FACTORS = [
        'Économique' => 1.0, 'Premium' => 1.8, 'Affaires' => 3.2,
        'Seconde' => 1.0, 'Première' => 1.5,
        'Standard' => 1.0, 'Supérieure' => 1.35, 'Suite' => 2.1,
    ];
    private const CHECK_IN = '15:00';
    private const CHECK_OUT = '11:00';
    private const PICK_UP = '09:00';
    private const DROP_OFF = '18:00';
    private const EARTH_RADIUS_KM = 6371;
    private const REFERENCE_LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function name(): string
    {
        return self::NAME;
    }

    public function search(TravelCriteria $criteria): array
    {
        $offers = match ($criteria->type) {
            TripType::HOTEL => $this->hotels($criteria),
            TripType::CAR => $this->cars($criteria),
            default => $this->routes($criteria),
        };
        usort($offers, static fn (TravelOffer $a, TravelOffer $b): int => (float) $a->amount <=> (float) $b->amount);

        return $offers;
    }

    public function refresh(Booking $booking): TravelOffer
    {
        $leg = static fn (?string $airline, ?string $number, \DateTimeImmutable $from, \DateTimeImmutable $to): Segment
            => new Segment((string) $airline, (string) $number, $from, $to);

        return new TravelOffer(
            'sim_' . $booking->getId(),
            self::NAME,
            (string) $booking->getAmount(),
            $leg($booking->getOutboundAirline(), $booking->getOutboundFlightNumber(), $booking->getDepartureDate(), $booking->getArrivalDate()),
            $booking->getArrivalReturnDate()
                ? $leg($booking->getInboundAirline(), $booking->getInboundFlightNumber(), $booking->getReturnDate(), $booking->getArrivalReturnDate())
                : null,
        );
    }

    public function issue(TravelOffer $offer, Traveller $traveller): Ticket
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

    /** @return list<TravelOffer> */
    private function routes(TravelCriteria $criteria): array
    {
        $outbounds = $this->departures($criteria, $criteria->origin, $criteria->destination, $criteria->departure);
        $inbounds = $criteria->return
            ? $this->departures($criteria, $criteria->destination, $criteria->origin, $criteria->return)
            : [[null, 0]];

        $offers = [];
        foreach ($outbounds as [$outbound, $outboundPrice]) {
            foreach ($inbounds as [$inbound, $inboundPrice]) {
                // Both times are local to the destination.
                if (!$inbound || $inbound->departure >= $outbound->arrival->modify('+1 hour')) {
                    $offers[] = $this->offer($criteria, $outboundPrice + $inboundPrice, $outbound, $inbound);
                }
            }
        }

        return $offers;
    }

    /** @return list<array{Segment, int}> flights or trains of one day with their price in euros */
    private function departures(TravelCriteria $criteria, Place $from, Place $to, \DateTimeImmutable $day): array
    {
        $rules = self::ROUTES[$criteria->type->value];
        $random = $this->random($criteria, $from->label() . $to->label() . $day->format('Ymd'));
        $distance = $this->distance($from, $to);
        $minutes = (int) (round(($rules['overhead'] + $distance / $rules['speed'] * 60) / 5) * 5);
        $basePrice = ($rules['base'] + $distance * $rules['perKm']) * self::CLASS_FACTORS[$criteria->travelClass] * $this->lateFactor($day);

        $departures = [];
        for ($i = 0; $i < $rules['perDay']; ++$i) {
            // One departure in each 4-hour slot between 6:00 and 22:00.
            $departure = (new \DateTimeImmutable($day->format('Y-m-d') . ' 06:00', new \DateTimeZone($from->timezone)))
                ->modify(sprintf('+%d minutes', $i * 240 + $random->getInt(0, 40) * 5));
            $arrival = $departure->modify("+$minutes minutes")->setTimezone(new \DateTimeZone($to->timezone));
            $code = array_keys($rules['carriers'])[$random->getInt(0, count($rules['carriers']) - 1)];
            $number = $code . $random->getInt(100, 999);
            $price = (int) round($basePrice * $random->getInt(85, 135) / 100);

            if ($departure > new \DateTimeImmutable('+1 hour')) {
                $departures[] = [new Segment($rules['carriers'][$code], $number, $this->local($departure), $this->local($arrival)), $price];
            }
        }

        return $departures;
    }

    /** @return list<TravelOffer> */
    private function hotels(TravelCriteria $criteria): array
    {
        $stay = $this->stay($criteria, self::CHECK_IN, self::CHECK_OUT);
        $random = $this->random($criteria, $criteria->destination->city);

        $offers = [];
        foreach ($stay ? self::HOTELS : [] as [$name, $stars, $night]) {
            $price = $night * self::CLASS_FACTORS[$criteria->travelClass] * $random->getInt(85, 130) / 100;
            $offers[] = $this->offer($criteria, (int) round($price) * $criteria->departure->diff($criteria->return)->days,
                new Segment($name, "$stars étoiles", ...$stay));
        }

        return $offers;
    }

    /** @return list<TravelOffer> */
    private function cars(TravelCriteria $criteria): array
    {
        $stay = $this->stay($criteria, self::PICK_UP, self::DROP_OFF);
        $random = $this->random($criteria, $criteria->destination->city);
        [$models, $day] = self::CARS[$criteria->travelClass];
        $days = $criteria->departure->diff($criteria->return)->days + 1;

        $offers = [];
        foreach ($stay ? self::RENTAL_COMPANIES : [] as $company) {
            foreach ($models as $model) {
                $offers[] = $this->offer($criteria, (int) round($day * $random->getInt(85, 130) / 100) * $days,
                    new Segment($company, "$model ou similaire", ...$stay));
            }
        }

        return $offers;
    }

    /** @return array{\DateTimeImmutable, \DateTimeImmutable}|null local start and end, null when it is too late today */
    private function stay(TravelCriteria $criteria, string $from, string $to): ?array
    {
        $timezone = new \DateTimeZone($criteria->destination->timezone);
        $start = new \DateTimeImmutable($criteria->departure->format('Y-m-d') . " $from", $timezone);
        $earliest = new \DateTimeImmutable('+1 hour', $timezone);
        if ($start < $earliest) {
            $start = $earliest->setTime((int) $earliest->format('H') + 1, 0);
            if ($start->format('Y-m-d') !== $criteria->departure->format('Y-m-d')) {
                return null;
            }
        }
        $end = new \DateTimeImmutable($criteria->return->format('Y-m-d') . " $to", $timezone);

        return $end > $start ? [$this->local($start), $this->local($end)] : null;
    }

    private function offer(TravelCriteria $criteria, int $price, Segment $outbound, ?Segment $inbound = null): TravelOffer
    {
        $id = 'sim_' . substr(sha1(serialize([$criteria->type, $criteria->destination, $criteria->travelClass, $outbound, $inbound])), 0, 20);

        return new TravelOffer($id, self::NAME, sprintf('%d.00', $price), $outbound, $inbound);
    }

    private function random(TravelCriteria $criteria, string $seed): \Random\Randomizer
    {
        return new \Random\Randomizer(new \Random\Engine\Mt19937(crc32($criteria->type->value . $seed . $criteria->travelClass)));
    }

    /** The closer the departure, the higher the price. */
    private function lateFactor(\DateTimeImmutable $day): float
    {
        $daysAhead = (new \DateTimeImmutable('today'))->diff($day)->days;

        return $daysAhead < 7 ? 1.4 : ($daysAhead < 21 ? 1.15 : 1);
    }

    /** Keeps the clock time of the place and drops its time zone, like airline APIs do. */
    private function local(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date->format('Y-m-d H:i'));
    }

    private function distance(Place $a, Place $b): float
    {
        $latitude = deg2rad($b->latitude - $a->latitude);
        $longitude = deg2rad($b->longitude - $a->longitude);
        $h = sin($latitude / 2) ** 2 + cos(deg2rad($a->latitude)) * cos(deg2rad($b->latitude)) * sin($longitude / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(sqrt($h));
    }
}
