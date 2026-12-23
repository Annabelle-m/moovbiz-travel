<?php

namespace App\Booking\Service;

class FlightSimulation
{
    /**
     * Retourne des vols simulés pour démo avec places disponibles
     *
     * @return array
     */
    public function getOutboundsFlights(): array
    {
        return [
            ['outboundAirline' => 'Air Demo', 'outboundFlightNumber' => 'AD101', 'departureTime' => '10:00', 'arrivalTime' => '11:00', 'amount' => '120€', 'travelClass' => 'Économique', 'seatsAvailable' => 5],
            ['outboundAirline' => 'Air Code', 'outboundFlightNumber' => 'AD102', 'departureTime' => '12:00', 'arrivalTime' => '13:30', 'amount' => '140€', 'travelClass' => 'Économique', 'seatsAvailable' => 0],
            ['outboundAirline' => 'Air Demo', 'outboundFlightNumber' => 'AD103', 'departureTime' => '14:00', 'arrivalTime' => '16:00', 'amount' => '150€', 'travelClass' => 'Économique', 'seatsAvailable' => 3],
            ['outboundAirline' => 'Trip Air ', 'outboundFlightNumber' => 'AD104', 'departureTime' => '16:00', 'arrivalTime' => '18:00', 'amount' => '130€', 'travelClass' => 'Économique', 'seatsAvailable' => 0],
            ['outboundAirline' => 'Air Demo', 'outboundFlightNumber' => 'AD105', 'departureTime' => '18:00', 'arrivalTime' => '20:00', 'amount' => '160€', 'travelClass' => 'Économique', 'seatsAvailable' => 1],

            ['outboundAirline' => 'Premium Air', 'outboundFlightNumber' => 'PA201', 'departureTime' => '10:30', 'arrivalTime' => '11:30', 'amount' => '620€', 'travelClass' => 'Premium', 'seatsAvailable' => 2],
            ['outboundAirline' => 'Code Premium', 'outboundFlightNumber' => 'PA202', 'departureTime' => '12:30', 'arrivalTime' => '14:00', 'amount' => '540€', 'travelClass' => 'Premium', 'seatsAvailable' => 0],
            ['outboundAirline' => 'Premium Air', 'outboundFlightNumber' => 'PA203', 'departureTime' => '14:30', 'arrivalTime' => '16:30', 'amount' => '650€', 'travelClass' => 'Premium', 'seatsAvailable' => 5],
            ['outboundAirline' => 'Airline Prem', 'outboundFlightNumber' => 'PA204', 'departureTime' => '16:30', 'arrivalTime' => '18:30', 'amount' => '730€', 'travelClass' => 'Premium', 'seatsAvailable' => 0],
            ['outboundAirline' => 'Premium Air', 'outboundFlightNumber' => 'PA205', 'departureTime' => '18:30', 'arrivalTime' => '20:30', 'amount' => '560€', 'travelClass' => 'Premium', 'seatsAvailable' => 3],

            ['outboundAirline' => 'Businnes Trip', 'outboundFlightNumber' => 'BA301', 'departureTime' => '09:00', 'arrivalTime' => '10:00', 'amount' => '900€', 'travelClass' => 'Affaires', 'seatsAvailable' => 0],
            ['outboundAirline' => 'Business Air', 'outboundFlightNumber' => 'BA302', 'departureTime' => '11:00', 'arrivalTime' => '12:30', 'amount' => '820€', 'travelClass' => 'Affaires', 'seatsAvailable' => 5],
            ['outboundAirline' => 'Business Air', 'outboundFlightNumber' => 'BA303', 'departureTime' => '13:00', 'arrivalTime' => '15:00', 'amount' => '950€', 'travelClass' => 'Affaires', 'seatsAvailable' => 2],
            ['outboundAirline' => 'Air Bus', 'outboundFlightNumber' => 'BA304', 'departureTime' => '15:00', 'arrivalTime' => '17:00', 'amount' => '830€', 'travelClass' => 'Affaires', 'seatsAvailable' => 0],
            ['outboundAirline' => 'Business Air', 'outboundFlightNumber' => 'BA305', 'departureTime' => '17:00', 'arrivalTime' => '19:00', 'amount' => '960€', 'travelClass' => 'Affaires', 'seatsAvailable' => 5],
        ];
    }

    public function getInboundsFlights(): array
    {
        return [
            ['inboundAirline' => 'SkyFly', 'inboundFlightNumber' => 'SF101', 'returnTime' => '21:00', 'arrivalReturnTime' => '22:00', 'amount' => '125€', 'travelClass' => 'Économique', 'seatsAvailable' => 5],
            ['inboundAirline' => 'SkyFly', 'inboundFlightNumber' => 'SF102', 'returnTime' => '23:00', 'arrivalReturnTime' => '00:30', 'amount' => '135€', 'travelClass' => 'Économique', 'seatsAvailable' => 0],
            ['inboundAirline' => 'SkyFly', 'inboundFlightNumber' => 'SF103', 'returnTime' => '20:00', 'arrivalReturnTime' => '21:30', 'amount' => '140€', 'travelClass' => 'Économique', 'seatsAvailable' => 5],
            ['inboundAirline' => 'SkyFly', 'inboundFlightNumber' => 'SF104', 'returnTime' => '22:30', 'arrivalReturnTime' => '23:30', 'amount' => '130€', 'travelClass' => 'Économique', 'seatsAvailable' => 0],
            ['inboundAirline' => 'SkyFly', 'inboundFlightNumber' => 'SF105', 'returnTime' => '19:00', 'arrivalReturnTime' => '20:00', 'amount' => '150€', 'travelClass' => 'Économique', 'seatsAvailable' => 1],

            ['inboundAirline' => 'AirLux', 'inboundFlightNumber' => 'AL201', 'returnTime' => '21:30', 'arrivalReturnTime' => '22:30', 'amount' => '625€', 'travelClass' => 'Premium', 'seatsAvailable' => 0],
            ['inboundAirline' => 'AirLux', 'inboundFlightNumber' => 'AL202', 'returnTime' => '23:30', 'arrivalReturnTime' => '00:45', 'amount' => '545€', 'travelClass' => 'Premium', 'seatsAvailable' => 5],
            ['inboundAirline' => 'AirLux', 'inboundFlightNumber' => 'AL203', 'returnTime' => '20:30', 'arrivalReturnTime' => '21:45', 'amount' => '555€', 'travelClass' => 'Premium', 'seatsAvailable' => 3],
            ['inboundAirline' => 'AirLux', 'inboundFlightNumber' => 'AL204', 'returnTime' => '22:00', 'arrivalReturnTime' => '23:15', 'amount' => '835€', 'travelClass' => 'Premium', 'seatsAvailable' => 0],
            ['inboundAirline' => 'AirLux', 'inboundFlightNumber' => 'AL205', 'returnTime' => '19:30', 'arrivalReturnTime' => '20:45', 'amount' => '765€', 'travelClass' => 'Premium', 'seatsAvailable' => 5],

            ['inboundAirline' => 'BizJet', 'inboundFlightNumber' => 'BJ301', 'returnTime' => '22:00', 'arrivalReturnTime' => '23:00', 'amount' => '1005€', 'travelClass' => 'Affaires', 'seatsAvailable' => 0],
            ['inboundAirline' => 'BizJet', 'inboundFlightNumber' => 'BJ302', 'returnTime' => '23:00', 'arrivalReturnTime' => '00:30', 'amount' => '925€', 'travelClass' => 'Affaires', 'seatsAvailable' => 5],
            ['inboundAirline' => 'BizJet', 'inboundFlightNumber' => 'BJ303', 'returnTime' => '21:00', 'arrivalReturnTime' => '22:30', 'amount' => '1255€', 'travelClass' => 'Affaires', 'seatsAvailable' => 3],
            ['inboundAirline' => 'BizJet', 'inboundFlightNumber' => 'BJ304', 'returnTime' => '22:30', 'arrivalReturnTime' => '23:30', 'amount' => '1435€', 'travelClass' => 'Affaires', 'seatsAvailable' => 0],
            ['inboundAirline' => 'BizJet', 'inboundFlightNumber' => 'BJ305', 'returnTime' => '20:30', 'arrivalReturnTime' => '21:30', 'amount' => '865€', 'travelClass' => 'Affaires', 'seatsAvailable' => 5],
        ];
    }

    /** Returns the offer for a flight number, or null if unknown or full. */
    public function findAvailable(string $flightNumber): ?array
    {
        foreach ([...$this->getOutboundsFlights(), ...$this->getInboundsFlights()] as $flight) {
            $number = $flight['outboundFlightNumber'] ?? $flight['inboundFlightNumber'];
            if ($number === $flightNumber && $flight['seatsAvailable'] > 0) {
                return $flight;
            }
        }

        return null;
    }

    public function search(string $travelClass): array
    {
        $map = ['economy' => 'Économique', 'premium' => 'Premium', 'business' => 'Affaires'];
        $className = $map[$travelClass] ?? $travelClass;

        return [
            'outbounds' => array_filter($this->getOutboundsFlights(), fn($f) => $f['travelClass'] === $className),
            'inbounds' => array_filter($this->getInboundsFlights(), fn($f) => $f['travelClass'] === $className),
        ];
    }
}
