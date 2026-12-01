<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Service\PasswordPolicy;
use App\Account\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;

final class ResetPasswordController extends AbstractController
{
    #[Route(path: '/reset-password/{token}', name: Routes::APP_RESET_PASSWORD, methods: ['GET', 'POST'])]
    public function resetPassword(
        string $token,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = $userRepository->findOneBy([
            'resetToken' => $token,
        ]);

        if (!$user || $user->getResetTokenExpiresAt() < new \DateTime()) {
            $this->addFlash(FlashType::ERROR, 'Lien de réinitialisation invalide ou expiré.');
            return $this->redirectToRoute(Routes::APP_LOGIN);
        }

        if ($request->isMethod(method: 'POST')) {
            $plainPassword = (string) $request->request->get('password');
            $confirmation = $request->request->get('password_confirm');

            if ($confirmation !== null && $confirmation !== $plainPassword) {
                $this->addFlash(FlashType::ERROR, 'Les deux mots de passe ne correspondent pas.');
                return $this->redirectToRoute(Routes::APP_RESET_PASSWORD, ['token' => $token]);
            }

            $violations = PasswordPolicy::violations($plainPassword, [
                $user->getFirstName(),
                $user->getLastName(),
                strstr((string) $user->getEmail(), '@', true) ?: '',
            ]);
            if ($violations !== []) {
                foreach ($violations as $message) {
                    $this->addFlash(FlashType::ERROR, $message);
                }
                return $this->redirectToRoute(Routes::APP_RESET_PASSWORD, ['token' => $token]);
            }

            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

            $user->setMustChangePassword(false);
            $user->setResetToken(null);
            $user->setResetTokenExpiresAt(null);

            $entityManager->flush();

            $this->addFlash(type: FlashType::SUCCESS, message: 'Votre mot de passe a été mis à jour avec succès.');

            return $this->redirectToRoute(route: Routes::APP_LOGIN);
        }

        return $this->render(view: 'security/reset_password.html.twig', parameters: [
            'token' => $token,
        ]);
    }

    #[Route(path: '/forgot-password', name: Routes::APP_FORGOT_PASSWORD)]
    public function forgotPassword(): Response
    {
        return $this->render(view: 'security/forgot_password.html.twig');
    }
}
