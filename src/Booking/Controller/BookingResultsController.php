<?php

namespace App\Booking\Controller;

use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\TripDates;
use App\Flight\Model\FlightCriteria;
use App\Flight\Service\AirportCatalog;
use App\Flight\Service\FlightOfferStore;
use App\Flight\Service\FlightSearch;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingResultsController extends AbstractController
{
    #[Route(path: '/results', name: Routes::BOOKING_RESULTS, methods: ['GET', 'POST'])]
    public function results(Request $request, AirportCatalog $airports, FlightSearch $flights, FlightOfferStore $store, LayoutResolver $layoutResolver): Response
    {
        $input = $request->request;
        if (!$input->get('departureDate')) {
            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        try {
            $criteria = FlightCriteria::create(
                $airports->resolve((string) $input->get('departureCity')),
                $airports->resolve((string) $input->get('arrivalCity')),
                TripDates::fromInput((string) $input->get('departureDate'), (string) $input->get('returnDate')),
                (string) $input->get('travelClass', 'Économique'),
            );
        } catch (InvalidBookingRequestException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        $offers = $flights->search($criteria);
        $store->save($criteria, $offers);

        return $this->render('booking/booking_results.html.twig', $layoutResolver->viewContext() + [
            'criteria' => $criteria,
            'offers' => $offers,
        ]);
    }
}
