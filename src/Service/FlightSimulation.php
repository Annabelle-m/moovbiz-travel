<?php

namespace App\Service;

class FlightSimulation
{
    /**
     * Retourne des vols simulés pour démo.
     *
     * @return array
     */

        public function mapClass(string $formClass): string
    {
        $map = [
            'economy' => 'Économique',
            'premium' => 'Premium',
            'business' => 'Affaires',
        ];

        return $map[$formClass] ?? 'Économique';
    }
    // =============================
    // ===== VOLS ALLER =====
    // =============================
    public function getOutboundsFlights(): array
    {
        return [
            // ===== CLASSE ECONOMIQUE =====
            [
                'airline' => 'Air Demo',
                'flightNumber' => 'AD101',
                'departureTime' => '10:00',
                'arrivalTime' => '11:00',
                'price' => '120€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'Air Demo',
                'flightNumber' => 'AD102',
                'departureTime' => '12:00',
                'arrivalTime' => '13:30',
                'price' => '140€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'Air Demo',
                'flightNumber' => 'AD103',
                'departureTime' => '14:00',
                'arrivalTime' => '16:00',
                'price' => '150€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'Air Demo',
                'flightNumber' => 'AD104',
                'departureTime' => '16:00',
                'arrivalTime' => '18:00',
                'price' => '130€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'Air Demo',
                'flightNumber' => 'AD105',
                'departureTime' => '18:00',
                'arrivalTime' => '20:00',
                'price' => '160€',
                'travelClass' => 'Économique'
            ],

            // ===== CLASSE PREMIUM =====
            [
                'airline' => 'Premium Air',
                'flightNumber' => 'PA201',
                'departureTime' => '10:30',
                'arrivalTime' => '11:30',
                'price' => '620€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'Premium Air',
                'flightNumber' => 'PA202',
                'departureTime' => '12:30',
                'arrivalTime' => '14:00',
                'price' => '540€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'Premium Air',
                'flightNumber' => 'PA203',
                'departureTime' => '14:30',
                'arrivalTime' => '16:30',
                'price' => '650€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'Premium Air',
                'flightNumber' => 'PA204',
                'departureTime' => '16:30',
                'arrivalTime' => '18:30',
                'price' => '730€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'Premium Air',
                'flightNumber' => 'PA205',
                'departureTime' => '18:30',
                'arrivalTime' => '20:30',
                'price' => '560€',
                'travelClass' => 'Premium'
            ],

            // ===== CLASSE AFFAIRE =====
            [
                'airline' => 'Business Air',
                'flightNumber' => 'BA301',
                'departureTime' => '09:00',
                'arrivalTime' => '10:00',
                'price' => '900€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'Business Air',
                'flightNumber' => 'BA302',
                'departureTime' => '11:00',
                'arrivalTime' => '12:30',
                'price' => '820€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'Business Air',
                'flightNumber' => 'BA303',
                'departureTime' => '13:00',
                'arrivalTime' => '15:00',
                'price' => '950€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'Business Air',
                'flightNumber' => 'BA304',
                'departureTime' => '15:00',
                'arrivalTime' => '17:00',
                'price' => '830€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'Business Air',
                'flightNumber' => 'BA305',
                'departureTime' => '17:00',
                'arrivalTime' => '19:00',
                'price' => '960€',
                'travelClass' => 'Affaires'
            ],
        ];
    }


    // =============================
    // ===== VOLS RETOUR =====
    // =============================

    // ===== CLASSE ECONOMIQUE =====
    public function getInboundsFlights(): array
    {
        return [
            [
                'airline' => 'SkyFly',
                'flightNumber' => 'SF101',
                'returnTime' => '21:00',
                'arrivalReturnTime' => '22:00',
                'price' => '125€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'SkyFly',
                'flightNumber' => 'SF102',
                'returnTime' => '23:00',
                'arrivalReturnTime' => '00:30',
                'price' => '135€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'SkyFly',
                'flightNumber' => 'SF103',
                'returnTime' => '20:00',
                'arrivalReturnTime' => '21:30',
                'price' => '140€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'SkyFly',
                'flightNumber' => 'SF104',
                'returnTime' => '22:30',
                'arrivalReturnTime' => '23:30',
                'price' => '130€',
                'travelClass' => 'Économique'
            ],
            [
                'airline' => 'SkyFly',
                'flightNumber' => 'SF105',
                'returnTime' => '19:00',
                'arrivalReturnTime' => '20:00',
                'price' => '150€',
                'travelClass' => 'Économique'
            ],

            // ===== CLASSE PREMIUM =====
            [
                'airline' => 'AirLux',
                'flightNumber' => 'AL201',
                'returnTime' => '21:30',
                'arrivalReturnTime' => '22:30',
                'price' => '625€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'AirLux',
                'flightNumber' => 'AL202',
                'returnTime' => '23:30',
                'arrivalReturnTime' => '00:45',
                'price' => '545€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'AirLux',
                'flightNumber' => 'AL203',
                'returnTime' => '20:30',
                'arrivalReturnTime' => '21:45',
                'price' => '555€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'AirLux',
                'flightNumber' => 'AL204',
                'returnTime' => '22:00',
                'arrivalReturnTime' => '23:15',
                'price' => '835€',
                'travelClass' => 'Premium'
            ],
            [
                'airline' => 'AirLux',
                'flightNumber' => 'AL205',
                'returnTime' => '19:30',
                'arrivalReturnTime' => '20:45',
                'price' => '765€',
                'travelClass' => 'Premium'
            ],

            // ===== CLASSE AFFAIRE =====
            [
                'airline' => 'BizJet',
                'flightNumber' => 'BJ301',
                'returnTime' => '22:00',
                'arrivalReturnTime' => '23:00',
                'price' => '1005€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'BizJet',
                'flightNumber' => 'BJ302',
                'returnTime' => '23:00',
                'arrivalReturnTime' => '00:30',
                'price' => '925€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'BizJet',
                'flightNumber' => 'BJ303',
                'returnTime' => '21:00',
                'arrivalReturnTime' => '22:30',
                'price' => '1255€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'BizJet',
                'flightNumber' => 'BJ304',
                'returnTime' => '22:30',
                'arrivalReturnTime' => '23:30',
                'price' => '1435€',
                'travelClass' => 'Affaires'
            ],
            [
                'airline' => 'BizJet',
                'flightNumber' => 'BJ305',
                'returnTime' => '20:30',
                'arrivalReturnTime' => '21:30',
                'price' => '865€',
                'travelClass' => 'Affaires'
            ],
        ];
    }

    // Filtrage par classe
    public function search(string $travelClass): array
    {
        return [
            'outbounds' => array_filter(
                $this->getOutboundsFlights(),
                fn ($flight) => $flight['travelClass'] === $travelClass
            ),
            'inbounds' => array_filter(
                $this->getInboundsFlights(),
                fn ($flight) => $flight['travelClass'] === $travelClass
            ),
        ];
    }
}