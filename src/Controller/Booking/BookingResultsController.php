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
public function results(Request $request, FlightSimulation $sim): Response
{
    $search = [
        'departureCity' => $request->request->get('departureCity'),
        'arrivalCity'   => $request->request->get('arrivalCity'),
        'departureDate' => new \DateTimeImmutable($request->request->get('departureDate')),
        'returnDate'    => $request->request->get('returnDate')
            ? new \DateTimeImmutable($request->request->get('returnDate'))
            : null,
        'travelClass'   => $request->request->get('travelClass', 'Économique'),
    ];

    $flights = $sim->search($search['travelClass']);

    return $this->render('booking/booking_results.html.twig', [
        'search'    => $search,
        'outbounds' => $flights['outbounds'],
        'inbounds'  => $flights['inbounds'],
    ]);
}

}
