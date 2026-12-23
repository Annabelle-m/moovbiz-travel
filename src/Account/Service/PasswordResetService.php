<?php

namespace App\Account\Service;

use App\Shared\Constant\Limit;
use App\Shared\Constant\Routes;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Password definition through the (invitation or reset) token link. */
final class PasswordResetService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly LoggerInterface $logger,
        private readonly string $mailerFrom,
    ) {
    }

    /** The user owning a token that has not expired yet, or null. */
    /** Sends a reset link to an active account. Silent otherwise, so accounts cannot be probed. */
    public function requestReset(string $email): void
    {
        $user = $this->users->findOneByEmail($email);
        if (!$user || !$user->isActive()) {
            return;
        }

        $token = bin2hex(random_bytes(Limit::RESET_TOKEN_BYTES));
        $user
            ->setResetToken($token)
            ->setResetTokenExpiresAt((new \DateTime())->modify('+' . Limit::PASSWORD_RESET_VALIDITY_HOURS . ' hours'));
        $this->users->save($user);

        $url = $this->urlGenerator->generate(Routes::APP_RESET_PASSWORD, ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

        try {
            $this->mailer->send(
                (new Email())
                    ->from($this->mailerFrom)
                    ->to($user->getEmail())
                    ->subject('Réinitialisation de votre mot de passe')
                    ->html($this->twig->render('emails/password_reset.html.twig', ['user' => $user, 'resetUrl' => $url]))
            );
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('Password reset e-mail not sent', ['exception' => $e]);
        }
    }

    public function findUserByValidToken(string $token): ?User
    {
        $user = $this->users->findOneByResetToken($token);

        return $user && $user->getResetTokenExpiresAt() >= new \DateTime() ? $user : null;
    }

    /**
     * Validates the new password and stores it.
     *
     * @return string[] error messages; empty when the password was changed
     */
    public function reset(User $user, string $plainPassword, ?string $confirmation): array
    {
        if ($confirmation !== null && $confirmation !== $plainPassword) {
            return ['Les deux mots de passe ne correspondent pas.'];
        }

        $violations = PasswordPolicy::violations($plainPassword, [
            $user->getFirstName(),
            $user->getLastName(),
            strstr((string) $user->getEmail(), '@', true) ?: '',
        ]);
        if ($violations !== []) {
            return $violations;
        }

        $user
            ->setPassword($this->passwordHasher->hashPassword($user, $plainPassword))
            ->setMustChangePassword(false)
            ->setResetToken(null)
            ->setResetTokenExpiresAt(null);
        $this->users->save($user);

        return [];
    }
}
