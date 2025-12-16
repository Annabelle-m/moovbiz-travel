<?php

namespace App\Controller\Consultant;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/consultant/dashboard', name: 'consultant_dashboard')]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_CONSULTANT'); 

        return $this->render('dashboard/consultant/index.html.twig', [
            'controller_name' => 'Consultant/DashboardController',
        ]);
    }
}
