<?php

namespace App\Security\Service;

use App\Account\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Mêmes règles que le formulaire web : compte validé par l'admin, mot de passe définitif défini. */
final class ApiUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && !$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('Votre compte est en attente de validation par l’administrateur.');
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
        if ($user instanceof User && $user->mustChangePassword()) {
            throw new CustomUserMessageAccountStatusException('Vous devez d’abord définir votre mot de passe.');
        }
    }
}
