<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

class BookingController extends AbstractController
{
    /**
     * Liste des réservations du consultant
     */
    public function list(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONSULTANT');

        return $this->render('dashboard/consultant/bookings/list.html.twig', [
            'bookings' => [],
        ]);
    }

    /**
     * Nouvelle demande de réservation
     */
    public function new(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONSULTANT');

        return $this->render('dashboard/consultant/bookings/new.html.twig');
    }

    /**
     * Annulation d'une réservation
     */
    public function cancel(int $id): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONSULTANT');

        // TODO : annulation réservation

        return $this->redirectToRoute('consultant_booking_list');
    }
}
