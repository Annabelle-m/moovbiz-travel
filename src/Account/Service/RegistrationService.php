<?php

namespace App\Account\Service;

use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use App\Shared\Constant\Role;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Self-registration: new accounts start inactive until an administrator activates them. */
final class RegistrationService
{
    private const INITIAL_BUDGET = 0;

    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly int $defaultReferentAdminId,
    ) {
    }

    public function register(User $user, string $plainPassword): void
    {
        $user
            ->setPassword($this->passwordHasher->hashPassword($user, $plainPassword))
            ->setRoles([Role::CONSULTANT])
            ->setIsActive(false)
            ->setBudget(self::INITIAL_BUDGET);

        $referent = $this->users->find($this->defaultReferentAdminId);
        if ($referent) {
            $user->setReferentAdmin($referent);
        }

        $this->users->save($user);
    }
}
