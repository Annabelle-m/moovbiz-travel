<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Form\RegisterType;
use App\Account\Service\RegistrationService;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class RegisterController extends AbstractController
{
    private const FIELD_PLAIN_PASSWORD = 'plainPassword';

    #[Route('/register', name: Routes::APP_REGISTER)]
    public function register(Request $request, RegistrationService $registration): Response
    {
        $user = new User();
        $form = $this->createForm(RegisterType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $registration->register($user, $form->get(self::FIELD_PLAIN_PASSWORD)->getData());

            $this->addFlash(FlashType::SUCCESS, 'Compte créé. Un administrateur doit l’activer avant votre première connexion.');

            return $this->redirectToRoute(Routes::APP_LOGIN);
        }

        return $this->render('register/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
