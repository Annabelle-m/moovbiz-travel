<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Si l'utilisateur est déjà connecté, on le redirige directement vers son dashboard
        if ($this->getUser()) {
            $roles = $this->getUser()->getRoles();

            if (in_array('ROLE_ADMIN', $roles, true)) {
                return $this->redirectToRoute('admin_dashboard');
            }

            if (in_array('ROLE_TRAVELER', $roles, true)) {
                return $this->redirectToRoute('traveller_dashboard');
            }

            if (in_array('ROLE_CONSULTANT', $roles, true)) {
                return $this->redirectToRoute('consultant_dashboard');
            }

            // Par défaut pour ROLE_USER ou autres
            return $this->redirectToRoute('app_home');
        }

        // Récupération de l'erreur de login (si présente)
        $error = $authenticationUtils->getLastAuthenticationError();

        // Dernier email saisi par l'utilisateur
        $lastUsername = $authenticationUtils->getLastUsername();

        // Affichage de la page de login (modal inclus)
        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        // Symfony gère la déconnexion automatiquement via le firewall
        throw new \LogicException('');
    }
}
