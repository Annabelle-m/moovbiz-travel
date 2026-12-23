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
            ->setMustChangePassword(false)
            ->setBudget(self::INITIAL_BUDGET);

        $referent = $this->referentAdmin();
        if ($referent) {
            $user->setReferentAdmin($referent)->setCompany($referent->getCompany());
        }

        $this->users->save($user);
    }

    /** The configured admin, otherwise the first active one. */
    private function referentAdmin(): ?User
    {
        $configured = $this->users->find($this->defaultReferentAdminId);
        if ($configured?->isAdmin() && $configured->isActive()) {
            return $configured;
        }

        foreach ($this->users->findAdmins() as $admin) {
            if ($admin->isActive()) {
                return $admin;
            }
        }

        return null;
    }
}
