<?php

namespace App\Travel\Service;

use App\Booking\Enum\TripType;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Travel\Model\Place;

/** Airports, stations and cities offered in the search forms (single source for the browser and the server). */
final class PlaceCatalog
{
    private const AIRPORTS = [
        // code => [city, country, latitude, longitude, timezone]; the first airport of a city is its default
        'CDG' => ['Paris', 'France', 49.01, 2.55, 'Europe/Paris'],
        'ORY' => ['Paris', 'France', 48.73, 2.36, 'Europe/Paris'],
        'LYS' => ['Lyon', 'France', 45.73, 5.08, 'Europe/Paris'],
        'MRS' => ['Marseille', 'France', 43.44, 5.22, 'Europe/Paris'],
        'NCE' => ['Nice', 'France', 43.66, 7.22, 'Europe/Paris'],
        'BOD' => ['Bordeaux', 'France', 44.83, -0.72, 'Europe/Paris'],
        'TLS' => ['Toulouse', 'France', 43.63, 1.37, 'Europe/Paris'],
        'LIL' => ['Lille', 'France', 50.56, 3.09, 'Europe/Paris'],
        'NTE' => ['Nantes', 'France', 47.15, -1.61, 'Europe/Paris'],
        'SXB' => ['Strasbourg', 'France', 48.54, 7.63, 'Europe/Paris'],
        'MPL' => ['Montpellier', 'France', 43.58, 3.96, 'Europe/Paris'],
        'BIQ' => ['Biarritz', 'France', 43.47, -1.53, 'Europe/Paris'],
        'AMS' => ['Amsterdam', 'Pays-Bas', 52.31, 4.76, 'Europe/Amsterdam'],
        'BCN' => ['Barcelone', 'Espagne', 41.30, 2.08, 'Europe/Madrid'],
        'BER' => ['Berlin', 'Allemagne', 52.37, 13.50, 'Europe/Berlin'],
        'BRU' => ['Bruxelles', 'Belgique', 50.90, 4.48, 'Europe/Brussels'],
        'FRA' => ['Francfort', 'Allemagne', 50.03, 8.57, 'Europe/Berlin'],
        'GVA' => ['Genève', 'Suisse', 46.24, 6.11, 'Europe/Zurich'],
        'IST' => ['Istanbul', 'Turquie', 41.28, 28.75, 'Europe/Istanbul'],
        'LIS' => ['Lisbonne', 'Portugal', 38.77, -9.13, 'Europe/Lisbon'],
        'LHR' => ['Londres', 'Royaume-Uni', 51.47, -0.45, 'Europe/London'],
        'LGW' => ['Londres', 'Royaume-Uni', 51.15, -0.19, 'Europe/London'],
        'MAD' => ['Madrid', 'Espagne', 40.49, -3.57, 'Europe/Madrid'],
        'MXP' => ['Milan', 'Italie', 45.63, 8.72, 'Europe/Rome'],
        'FCO' => ['Rome', 'Italie', 41.80, 12.25, 'Europe/Rome'],
        'JFK' => ['New York', 'États-Unis', 40.64, -73.78, 'America/New_York'],
        'LAX' => ['Los Angeles', 'États-Unis', 33.94, -118.41, 'America/Los_Angeles'],
        'SFO' => ['San Francisco', 'États-Unis', 37.62, -122.38, 'America/Los_Angeles'],
        'MIA' => ['Miami', 'États-Unis', 25.79, -80.29, 'America/New_York'],
        'LAS' => ['Las Vegas', 'États-Unis', 36.08, -115.15, 'America/Los_Angeles'],
        'BKK' => ['Bangkok', 'Thaïlande', 13.69, 100.75, 'Asia/Bangkok'],
        'HKG' => ['Hong Kong', 'Chine', 22.31, 113.91, 'Asia/Hong_Kong'],
        'KUL' => ['Kuala Lumpur', 'Malaisie', 2.75, 101.71, 'Asia/Kuala_Lumpur'],
        'PEK' => ['Pékin', 'Chine', 40.08, 116.58, 'Asia/Shanghai'],
        'ICN' => ['Séoul', 'Corée du Sud', 37.46, 126.44, 'Asia/Seoul'],
        'HND' => ['Tokyo', 'Japon', 35.55, 139.78, 'Asia/Tokyo'],
        'SYD' => ['Sydney', 'Australie', -33.95, 151.18, 'Australia/Sydney'],
    ];

    private const STATIONS = [
        // name => [city, country, latitude, longitude, timezone]; the first station of a city is its default
        'Paris Gare de Lyon' => ['Paris', 'France', 48.84, 2.37, 'Europe/Paris'],
        'Paris Gare du Nord' => ['Paris', 'France', 48.88, 2.36, 'Europe/Paris'],
        'Paris Montparnasse' => ['Paris', 'France', 48.84, 2.32, 'Europe/Paris'],
        'Paris Est' => ['Paris', 'France', 48.88, 2.36, 'Europe/Paris'],
        'Lyon Part-Dieu' => ['Lyon', 'France', 45.76, 4.86, 'Europe/Paris'],
        'Marseille Saint-Charles' => ['Marseille', 'France', 43.30, 5.38, 'Europe/Paris'],
        'Nice Ville' => ['Nice', 'France', 43.70, 7.26, 'Europe/Paris'],
        'Bordeaux Saint-Jean' => ['Bordeaux', 'France', 44.83, -0.56, 'Europe/Paris'],
        'Toulouse Matabiau' => ['Toulouse', 'France', 43.61, 1.45, 'Europe/Paris'],
        'Lille Europe' => ['Lille', 'France', 50.64, 3.08, 'Europe/Paris'],
        'Nantes' => ['Nantes', 'France', 47.22, -1.54, 'Europe/Paris'],
        'Rennes' => ['Rennes', 'France', 48.10, -1.67, 'Europe/Paris'],
        'Strasbourg' => ['Strasbourg', 'France', 48.59, 7.73, 'Europe/Paris'],
        'Montpellier Saint-Roch' => ['Montpellier', 'France', 43.60, 3.88, 'Europe/Paris'],
        'Dijon Ville' => ['Dijon', 'France', 47.32, 5.03, 'Europe/Paris'],
        'Grenoble' => ['Grenoble', 'France', 45.19, 5.71, 'Europe/Paris'],
        'Bruxelles-Midi' => ['Bruxelles', 'Belgique', 50.84, 4.34, 'Europe/Brussels'],
        'Amsterdam Centraal' => ['Amsterdam', 'Pays-Bas', 52.38, 4.90, 'Europe/Amsterdam'],
        'Londres St Pancras' => ['Londres', 'Royaume-Uni', 51.53, -0.13, 'Europe/London'],
        'Genève Cornavin' => ['Genève', 'Suisse', 46.21, 6.14, 'Europe/Zurich'],
        'Francfort Hbf' => ['Francfort', 'Allemagne', 50.11, 8.66, 'Europe/Berlin'],
        'Milan Centrale' => ['Milan', 'Italie', 45.49, 9.20, 'Europe/Rome'],
        'Barcelone Sants' => ['Barcelone', 'Espagne', 41.38, 2.14, 'Europe/Madrid'],
    ];

    /** @return list<string> */
    public function labels(TripType $type): array
    {
        return array_map(static fn (Place $place): string => $place->label(), $this->places($type));
    }

    /**
     * Accepts a label ("Rome, Italie (FCO)"), an airport code in brackets or a city name ("Rome").
     *
     * @throws InvalidBookingRequestException
     */
    public function resolve(TripType $type, string $input): Place
    {
        $input = mb_strtolower(trim($input));
        $code = preg_match('/\(([a-z]{3})\)$/', $input, $match) ? strtoupper($match[1]) : null;
        $places = $this->places($type);
        foreach ($places as $place) {
            if ($input === mb_strtolower($place->label()) || ($code && $code === $place->code)) {
                return $place;
            }
        }
        foreach ($places as $place) {
            if ($input === mb_strtolower($place->city)) {
                return $place;
            }
        }

        throw new InvalidBookingRequestException('Ville inconnue : choisissez une ville proposée dans la liste.');
    }

    /** @return list<Place> */
    private function places(TripType $type): array
    {
        $places = [];
        if ($type === TripType::TRAIN) {
            foreach (self::STATIONS as $name => $station) {
                $places[] = new Place(...$station, name: $name);
            }

            return $places;
        }
        foreach (self::AIRPORTS as $code => $airport) {
            if ($type === TripType::FLIGHT) {
                $places[] = new Place(...$airport, code: $code);
            } else {
                $places[$airport[0]] ??= new Place(...$airport); // hotels and cars: one entry per city
            }
        }

        return array_values($places);
    }
}
