<?php

namespace App\Controller\Booking;

use App\Service\FlightSimulation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_CONSULTANT')]
class BookingResultsController extends AbstractController
{
    #[Route('/results', name: 'booking_results', methods: ['GET', 'POST'])]
    public function results(
        Request $request,
        FlightSimulation $flightSimulation
    ): Response {

        // =============================
        // Récupération GET ou POST
        // =============================
        $data = $request->isMethod('POST')
            ? $request->request
            : $request->query;

        $origin        = $data->get('origin');
        $destination   = $data->get('destination');
        $departureDate = $data->get('date_departure');
        $returnDate    = $data->get('date_return');
        $travelClass   = $data->get('travel_class');
        $tripType      = $data->get('trip_type', 'roundtrip');

        // =============================
        // Sécurité minimale
        // =============================
        if (!$origin || !$destination || !$departureDate || !$travelClass) {
            throw new \RuntimeException('Données de recherche incomplètes');
        }

        // =============================
        // Simulation des vols
        // =============================
        $flights = $flightSimulation->search($travelClass);

        // =============================
        // Données envoyées au Twig
        // =============================
        $searchData = [
            'tripType'      => $tripType,
            'origin'        => $origin,
            'destination'   => $destination,
            'departureDate' => new \DateTimeImmutable($departureDate),
            'returnDate'    => ($tripType === 'roundtrip' && $returnDate)
                ? new \DateTimeImmutable($returnDate)
                : null,
            'travelClass'   => $travelClass,
        ];

        return $this->render('booking/booking_results.html.twig', [
            'search'    => $searchData,
            'outbounds' => $flights['outbounds'],
            'inbounds'  => $flights['inbounds'],
        ]);
    }
}
