<?php

namespace App\Booking\Controller;

use App\Flight\Service\AirportCatalog;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
    public function newBookingRequest(LayoutResolver $layoutResolver, AirportCatalog $airports): Response
    {
        return $this->render('booking/booking_request_form.html.twig', $layoutResolver->viewContext() + [
            'airports' => $airports->labels(),
        ]);
    }
}
