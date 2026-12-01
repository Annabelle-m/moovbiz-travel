<?php

namespace App\Home\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Shared\Constant\Routes;

final class HomeController extends AbstractController
{
    #[Route('/', name: Routes::APP_HOME)]
    #[Route('/home', name: Routes::APP_HOME_LEGACY)]
    public function index(): Response
    {
        return $this->render('home/index.html.twig', [
            'controller_name' => 'HomeController',
        ]);
    }

    #[Route('/login', name: Routes::APP_LOGIN)]
    public function login(): Response
    {
        return $this->render('security/login.html.twig');
    }

    #[Route('/register', name: Routes::APP_REGISTER)]
    public function register(): Response
    {
        return $this->render('register/register.html.twig');
    }
}
