<?php

namespace App\Controller\Traveller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/traveller')]
class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'traveller_profile')]
    public function index(): Response
    {
        return $this->render('dashboard/traveller/profile.html.twig');
    }
}
