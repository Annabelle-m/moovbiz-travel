<?php

namespace App\Tests\Controller;

use PHPUnit\Framework\TestCase;
use App\Controller\Booking\BookingController;
use App\Service\FlightSimulation;
use Symfony\Component\HttpFoundation\Request;

class BookingControllerUnitTest extends TestCase
{
    public function testResultsReturnsFlights()
    {
        $flightSimulationMock = $this->createMock(FlightSimulation::class);

        $flightSimulationMock->method('search')->willReturn([
            'outbounds' => [
                ['airline' => 'TestAir', 'flightNumber' => 'TA123', 'departureTime' => '10:00', 'arrivalTime' => '12:00', 'price' => '100€', 'seatsAvailable' => 5]
            ],
            'inbounds' => []
        ]);

        $controller = new BookingController();

        $request = new Request([], [ // POST data
            'trip_type' => 'oneway',
            'origin' => 'Paris',
            'arrival' => 'Londres',
            'date_departure' => '2026-02-01',
            'travel_class' => 'economy'
        ]);
        $request->setMethod('POST');

        $response = $controller->results($request, $flightSimulationMock);

        // On teste qu'on obtient bien un objet Response
        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\Response::class, $response);
        // Optionnel : vérifier que le contenu contient la compagnie simulée
        $this->assertStringContainsString('TestAir', $response->getContent());
    }
}
