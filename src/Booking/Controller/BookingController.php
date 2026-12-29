<?php

namespace App\Booking\Controller;

use App\Booking\Enum\TripType;
use App\Travel\Service\PlaceCatalog;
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
class BookingController extends AbstractController
{
    #[Route(path: '/home', name: Routes::BOOKING_INDEX)]
    public function index(LayoutResolver $layoutResolver): Response
    {
        return $this->render('booking/booking_index.html.twig', $layoutResolver->viewContext());
    }

    #[Route(path: '/request', name: Routes::NEW_BOOKING_REQUEST)]
    public function newBookingRequest(Request $request, LayoutResolver $layoutResolver, PlaceCatalog $places): Response
    {
        $type = TripType::tryFrom($request->query->getString('type')) ?? TripType::FLIGHT;

        return $this->render('booking/booking_request_form.html.twig', $layoutResolver->viewContext() + [
            'type' => $type,
            'types' => TripType::cases(),
            'places' => $places->labels($type),
        ]);
    }
}
