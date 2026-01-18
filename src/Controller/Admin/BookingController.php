<?php

namespace App\Controller\Admin;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends AbstractController
{
    public function list(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('dashboard/admin/bookings/list.html.twig', [
            'bookings' => [],
        ]);
    }

    public function show(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('dashboard/admin/bookings/show.html.twig', [
            'bookingId' => $id,
        ]);
    }

    public function delete(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // TODO suppression

        return $this->redirectToRoute('admin_booking_list');
    }
}
