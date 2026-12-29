<?php

namespace App\Flight\Service;

use App\Booking\Exception\InvalidBookingRequestException;
use App\Flight\Model\Airport;

/** Airports offered in the search form (single source for the browser and the server). */
final class AirportCatalog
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

    /** @return list<string> */
    public function labels(): array
    {
        return array_map(fn (string $code): string => $this->get($code)->label(), array_keys(self::AIRPORTS));
    }

    /**
     * Accepts a label with its code ("Rome, Italie (FCO)") or a city name ("Rome").
     *
     * @throws InvalidBookingRequestException
     */
    public function resolve(string $input): Airport
    {
        if (preg_match('/\(([A-Z]{3})\)\s*$/', $input, $match) && isset(self::AIRPORTS[$match[1]])) {
            return $this->get($match[1]);
        }
        foreach (self::AIRPORTS as $code => [$city]) {
            if (mb_strtolower(trim($input)) === mb_strtolower($city)) {
                return $this->get($code);
            }
        }

        throw new InvalidBookingRequestException('Ville inconnue : choisissez une ville proposée dans la liste.');
    }

    private function get(string $code): Airport
    {
        return new Airport($code, ...self::AIRPORTS[$code]);
    }
}
