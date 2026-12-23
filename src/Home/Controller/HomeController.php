<?php

namespace App\Home\Controller;

use App\Home\Service\ContactMailer;
use App\Shared\Constant\CsrfToken;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: Routes::APP_HOME)]
    #[Route('/home', name: Routes::APP_HOME_LEGACY)]
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/contact', name: Routes::APP_CONTACT, methods: ['POST'])]
    public function contact(Request $request, ContactMailer $contactMailer): Response
    {
        $data = array_map(
            static fn ($value): string => trim((string) $value),
            $request->request->all()
        );

        if (!$this->isCsrfTokenValid(CsrfToken::CONTACT, $data[CsrfToken::FORM_FIELD] ?? '')) {
            $this->addFlash(FlashType::ERROR, 'Jeton de sécurité invalide, veuillez réessayer.');
        } elseif (($data['nom'] ?? '') === '' || ($data['message'] ?? '') === '' || !filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            $this->addFlash(FlashType::ERROR, 'Merci de renseigner votre nom, un e-mail valide et un message.');
        } elseif ($contactMailer->send($data)) {
            $this->addFlash(FlashType::SUCCESS, 'Merci, votre message a bien été envoyé.');
        } else {
            $this->addFlash(FlashType::ERROR, 'Votre message n’a pas pu être envoyé. Réessayez plus tard.');
        }

        return $this->redirect($this->generateUrl(Routes::APP_HOME) . '#contact');
    }
}
