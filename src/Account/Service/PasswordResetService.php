<?php

namespace App\Account\Service;

use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Password definition through the (invitation or reset) token link. */
final class PasswordResetService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /** The user owning a token that has not expired yet, or null. */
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
