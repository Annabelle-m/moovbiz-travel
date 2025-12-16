<?php

namespace App\Controller\Traveller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/traveller/dashboard', name: 'traveller_dashboard')]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_TRAVELLER');

        return $this->render('dashboard/traveller/index.html.twig', [
            'controller_name' => 'Traveller/DashboardController',
        ]);
    }
}
