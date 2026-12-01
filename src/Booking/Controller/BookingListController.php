<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Service\BookingQueryService;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingListController extends AbstractController
{
    /** Lists every booking of the signed-in user (upcoming, past, cancelled). */
    #[Route(path: '/list', name: Routes::BOOKING_LIST)]
    public function index(BookingQueryService $bookingQuery, LayoutResolver $layoutResolver): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $bookings = $bookingQuery->forUser($user);

        return $this->render('booking/booking_list.html.twig', $layoutResolver->viewContext() + [
            'upcomingBookings' => $bookings['upcoming'],
            'pastBookings' => $bookings['past'],
            'cancelledBookings' => $bookings['cancelled'],
        ]);
    }
}
