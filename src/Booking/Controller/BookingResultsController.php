<?php

namespace App\Booking\Controller;

use App\Booking\Enum\TripType;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\TripDates;
use App\Travel\Model\TravelCriteria;
use App\Travel\Service\PlaceCatalog;
use App\Travel\Service\TravelOfferStore;
use App\Travel\Service\TravelSearch;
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
    public function results(Request $request, PlaceCatalog $places, TravelSearch $search, TravelOfferStore $store, LayoutResolver $layoutResolver): Response
    {
        $input = $request->request;
        if (!$input->get('departureDate')) {
            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        $type = TripType::tryFrom($input->getString('type')) ?? TripType::FLIGHT;
        try {
            $destination = $places->resolve($type, $input->getString('arrivalCity'));
            $criteria = TravelCriteria::create(
                $type,
                $type->isRoute() ? $places->resolve($type, $input->getString('departureCity')) : $destination,
                $destination,
                TripDates::fromInput($input->getString('departureDate'), $input->getString('returnDate')),
                $input->getString('travelClass', $type->classes()[0]),
            );
        } catch (InvalidBookingRequestException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST, ['type' => $type->value]);
        }

        $offers = $search->search($criteria);
        $store->save($criteria, $offers);

        return $this->render('booking/booking_results.html.twig', $layoutResolver->viewContext() + [
            'criteria' => $criteria,
            'offers' => $offers,
        ]);
    }
}
