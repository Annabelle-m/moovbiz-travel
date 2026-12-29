<?php

namespace App\Booking\Controller;

use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\FlightSimulation;
use App\Booking\Service\TripDates;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingResultsController extends AbstractController
{
    #[Route(path: '/results', name: Routes::BOOKING_RESULTS, methods: ['GET', 'POST'])]
    public function results(Request $request, FlightSimulation $sim, LayoutResolver $layoutResolver): Response
    {
        if (!$request->request->get('departureDate')) {
            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        try {
            $dates = TripDates::fromInput(
                (string) $request->request->get('departureDate'),
                (string) $request->request->get('returnDate')
            );
        } catch (InvalidBookingRequestException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        $search = [
            'departureCity' => $request->request->get(key: 'departureCity'),
            'arrivalCity' => $request->request->get(key: 'arrivalCity'),
            'departureDate' => $dates->departure,
            'returnDate' => $dates->return,
            'travelClass' => $request->request->get('travelClass', default: 'Économique'),
        ];

        $flights = $sim->search(travelClass: $search['travelClass']);

        return $this->render('booking/booking_results.html.twig', $layoutResolver->viewContext() + [
            'search' => $search,
            'outbounds' => $flights['outbounds'],
            'inbounds' => $flights['inbounds'],
        ]);
    }
}
