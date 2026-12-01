<?php

namespace App\Security\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: Routes::APP_LOGIN)]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Si l'utilisateur est déjà connecté, on le redirige directement vers son dashboard
        if ($this->getUser()) {
            $roles = $this->getUser()->getRoles();

            if (in_array(Role::ADMIN, $roles, true)) {
                return $this->redirectToRoute(Routes::ADMIN_DASHBOARD);
            }

            if (in_array(Role::CONSULTANT, $roles, true)) {
                return $this->redirectToRoute(Routes::CONSULTANT_DASHBOARD);
            }

            // Par défaut 
            return $this->redirectToRoute(Routes::APP_HOME);
        }

        // Récupération de l'erreur de login (si présente)
        $error = $authenticationUtils->getLastAuthenticationError();

        // Dernier email saisi par l'utilisateur
        $lastUsername = $authenticationUtils->getLastUsername();

        // Message erreur affiché
        $errorMessage = $error ? "Adresse Email et/ou mot de passe incorrect" : null;

        
        return $this->render('security/login.html.twig', [
            'errorMessage' => $errorMessage,
            'last_username' => $lastUsername,
        ]);
    }

    #[Route(path: '/logout', name: Routes::APP_LOGOUT)]
    public function logout(): void
    {
        // Symfony gère la déconnexion automatiquement via le firewall
        throw new \LogicException('');
    }
}
