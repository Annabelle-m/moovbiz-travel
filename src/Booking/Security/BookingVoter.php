<?php

namespace App\Booking\Security;

use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Travellers handle their own bookings; administrators also handle those of their company. */
final class BookingVoter extends Voter
{
    public const HANDLE = 'BOOKING_HANDLE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::HANDLE && $subject instanceof Booking;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        $company = $subject->getUser()->getCompany();

        return $subject->getUser() === $user || ($user->isAdmin() && $company && $company === $user->getCompany());
    }
}
