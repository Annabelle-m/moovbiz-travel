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

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingResultsController extends AbstractController
{
    #[Route(path: '/results', name: Routes::BOOKING_RESULTS, methods: ['GET', 'POST'])]
    public function results(Request $request, FlightSimulation $sim): Response
    {
        // =============================
        // Détermination du layout selon le rôle
        // =============================
        $isAdmin = $this->isGranted(attribute: Role::ADMIN);

        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? Routes::ADMIN_DASHBOARD
            : Routes::CONSULTANT_DASHBOARD;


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

        return $this->render(view: 'booking/booking_results.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'search' => $search,
            'outbounds' => $flights['outbounds'],
            'inbounds' => $flights['inbounds'],
        ]);
    }
}
