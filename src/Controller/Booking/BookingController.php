<?php

namespace App\Controller\Booking;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/booking')]
class BookingController extends AbstractController
{

    #[Route('/home', name: 'booking_index')]
    public function bookingList(): Response
    {
        return $this->render('booking/booking_index.html.twig');
    }

    #[Route('/new', name: 'new_booking')]
    public function new(): Response
    {
        return $this->render('booking/new_booking.html.twig');
    }

    #[Route('/new/request', name: 'new_booking_request')]
    public function newBookingRequest(): Response
    {
        return $this->render('booking/travel_request_form.html.twig', [
            'upcomingBookings' => [],
        ]);
    }
}
