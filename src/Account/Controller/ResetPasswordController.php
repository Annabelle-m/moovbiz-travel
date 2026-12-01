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

final class ResetPasswordController extends AbstractController
{
    #[Route(path: '/reset-password/{token}', name: 'app_reset_password', methods: ['GET', 'POST'])]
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
            $this->addFlash('error', 'Lien de réinitialisation invalide ou expiré.');
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod(method: 'POST')) {
            $plainPassword = (string) $request->request->get('password');
            $confirmation = $request->request->get('password_confirm');

            if ($confirmation !== null && $confirmation !== $plainPassword) {
                $this->addFlash('error', 'Les deux mots de passe ne correspondent pas.');
                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }

            $violations = PasswordPolicy::violations($plainPassword, [
                $user->getFirstName(),
                $user->getLastName(),
                strstr((string) $user->getEmail(), '@', true) ?: '',
            ]);
            if ($violations !== []) {
                foreach ($violations as $message) {
                    $this->addFlash('error', $message);
                }
                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }

            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

            $user->setMustChangePassword(false);
            $user->setResetToken(null);
            $user->setResetTokenExpiresAt(null);

            $entityManager->flush();

            $this->addFlash(type: 'success', message: 'Votre mot de passe a été mis à jour avec succès.');

            return $this->redirectToRoute(route: 'app_login');
        }

        return $this->render(view: 'security/reset_password.html.twig', parameters: [
            'token' => $token,
        ]);
    }

    #[Route(path: '/forgot-password', name: 'app_forgot_password')]
    public function forgotPassword(): Response
    {
        return $this->render(view: 'security/forgot_password.html.twig');
    }
}
