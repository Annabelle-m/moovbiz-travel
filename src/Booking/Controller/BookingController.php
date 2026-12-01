<?php

namespace App\Booking\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: 'ROLE_CONSULTANT')]
class BookingController extends AbstractController
{

    #[Route(path: '/home', name: 'booking_index')]
    public function bookingList(): Response
    {
        $layout = $this->isGranted('ROLE_ADMIN')
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

                  $dashboardRoute = $this->isGranted(attribute: 'ROLE_ADMIN')
            ? 'admin_dashboard'
            : 'consultant_dashboard';

        return $this->render(view: 'booking/booking_index.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
        ]);
    }

    #[Route(path: '/request', name: 'new_booking_request')]
    public function newBookingRequest(): Response
    {
        $layout = $this->isGranted(attribute: 'ROLE_ADMIN')
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $this->isGranted(attribute: 'ROLE_ADMIN')
            ? 'admin_dashboard'
            : 'consultant_dashboard';

        return $this->render(view: 'booking/booking_request_form.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
        ]);
    }
}
