<?php

namespace App\Booking\Service;

use App\Account\Entity\User;
use App\Booking\Enum\Status;

/**
 * Business rules on booking approval.
 *
 *  - Validation on every booking is the default; an admin can switch it off for a user and
 *    set an automatic-approval threshold instead.
 *  - The threshold can never be higher than the per-trip cap.
 */
final class BookingApprovalPolicy
{
    /**
     * @return string|null an error message when the settings are inconsistent, null when valid
     */
    public static function validateSettings(?int $tripCap, bool $requiresValidation, ?int $threshold): ?string
    {
        if ($tripCap !== null && $tripCap < 0) {
            return 'Le plafond par voyage ne peut pas être négatif.';
        }
        if ($requiresValidation) {
            return null; // the threshold is ignored while every booking needs approval
        }
        if ($threshold === null) {
            return 'Indiquez le montant sous lequel la validation est automatique.';
        }
        if ($threshold < 0) {
            return 'Le seuil de validation automatique ne peut pas être négatif.';
        }
        if ($tripCap !== null && $threshold > $tripCap) {
            return sprintf('Le seuil de validation automatique ne peut pas être supérieur au plafond par voyage (%d €).', $tripCap);
        }

        return null;
    }

    public function exceedsCap(User $user, float $amount): bool
    {
        $cap = $user->getTripCap();

        return $cap !== null && $amount > $cap;
    }

    public function statusFor(User $user, bool $isAdmin, float $amount): Status
    {
        if ($isAdmin) {
            return Status::APPROVED;
        }
        if ($user->requiresValidation()) {
            return Status::PENDING;
        }

        $threshold = $user->getAutoValidationThreshold();

        return $threshold !== null && $amount <= $threshold ? Status::APPROVED : Status::PENDING;
    }
}
