<?php

namespace App\Account\Controller;

use App\Account\Service\PasswordResetService;
use App\Shared\Constant\CsrfToken;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ResetPasswordController extends AbstractController
{
    private const FIELD_PASSWORD = 'password';
    private const FIELD_CONFIRMATION = 'password_confirm';

    #[Route(path: '/reset-password/{token}', name: Routes::APP_RESET_PASSWORD, methods: ['GET', 'POST'])]
    public function resetPassword(string $token, Request $request, PasswordResetService $passwordReset): Response
    {
        $user = $passwordReset->findUserByValidToken($token);
        if (!$user) {
            $this->addFlash(FlashType::ERROR, 'Lien de réinitialisation invalide ou expiré.');

            return $this->redirectToRoute(Routes::APP_LOGIN);
        }

        if ($request->isMethod('POST')) {
            $errors = $passwordReset->reset(
                $user,
                (string) $request->request->get(self::FIELD_PASSWORD),
                $request->request->get(self::FIELD_CONFIRMATION)
            );

            if ($errors !== []) {
                foreach ($errors as $message) {
                    $this->addFlash(FlashType::ERROR, $message);
                }

                return $this->redirectToRoute(Routes::APP_RESET_PASSWORD, ['token' => $token]);
            }

            $this->addFlash(FlashType::SUCCESS, 'Votre mot de passe a été mis à jour avec succès.');

            return $this->redirectToRoute(Routes::APP_LOGIN);
        }

        return $this->render('security/reset_password.html.twig', ['token' => $token]);
    }

    #[Route(path: '/forgot-password', name: Routes::APP_FORGOT_PASSWORD)]
    public function forgotPassword(Request $request, PasswordResetService $passwordReset): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(CsrfToken::FORGOT_PASSWORD, (string) $request->request->get(CsrfToken::FORM_FIELD))) {
                $this->addFlash(FlashType::ERROR, 'Jeton de sécurité invalide, veuillez réessayer.');
            } else {
                $passwordReset->requestReset((string) $request->request->get('email'));
                $this->addFlash(FlashType::SUCCESS, 'Si un compte actif correspond à cette adresse, un lien vient de vous être envoyé.');
            }

            return $this->redirectToRoute(Routes::APP_FORGOT_PASSWORD);
        }

        return $this->render('security/forgot_password.html.twig');
    }
}
