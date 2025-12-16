<?php

namespace App\Controller\Traveller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/traveller')]
class ReservationController extends AbstractController
{
    #[Route('/reservations', name: 'traveller_reservations')]
    public function index(): Response
    {
        return $this->render('dashboard/traveller/reservations.html.twig');
    }

    #[Route('/reservation/new', name: 'traveller_reservation_new')]
    public function new(): Response
    {
        return $this->render('dashboard/traveller/reservation_new.html.twig');
    }
}
