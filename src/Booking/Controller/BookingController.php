<?php

namespace App\Booking\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingController extends AbstractController
{

    #[Route(path: '/home', name: Routes::BOOKING_INDEX)]
    public function bookingList(): Response
    {
        $layout = $this->isGranted(Role::ADMIN)
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

                  $dashboardRoute = $this->isGranted(attribute: Role::ADMIN)
            ? Routes::ADMIN_DASHBOARD
            : Routes::CONSULTANT_DASHBOARD;

        return $this->render(view: 'booking/booking_index.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
        ]);
    }

    #[Route(path: '/request', name: Routes::NEW_BOOKING_REQUEST)]
    public function newBookingRequest(): Response
    {
        $layout = $this->isGranted(attribute: Role::ADMIN)
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $this->isGranted(attribute: Role::ADMIN)
            ? Routes::ADMIN_DASHBOARD
            : Routes::CONSULTANT_DASHBOARD;

        return $this->render(view: 'booking/booking_request_form.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
        ]);
    }
}
