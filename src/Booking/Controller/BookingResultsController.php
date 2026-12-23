<?php

namespace App\Booking\Controller;

use App\Booking\Service\FlightSimulation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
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

        $search = [
            'departureCity' => $request->request->get(key: 'departureCity'),
            'arrivalCity' => $request->request->get(key: 'arrivalCity'),
            'departureDate' => new \DateTimeImmutable(datetime: $request->request->get('departureDate')),
            'returnDate' => $request->request->get(key: 'returnDate')
                ? new \DateTimeImmutable(datetime: $request->request->get(key: 'returnDate'))
                : null,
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
