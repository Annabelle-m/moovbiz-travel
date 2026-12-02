<?php

namespace App\Account\Service;

use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use App\Shared\Constant\TravelPreference;

/** Self-service profile changes (contact details only). */
final class ProfileService
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    /**
     * @param array<string, mixed> $data posted fields: phone, address, zipCode, city
     *
     * @return bool true when something actually changed
     */
    public function updateContact(User $user, array $data): bool
    {
        $before = [$user->getPhone(), $user->getAddress(), $user->getZipCode(), $user->getCity()];

        $phone = $data['phone'] ?? null;
        $user
            ->setPhone($phone !== null && $phone !== '' ? (int) $phone : null)
            ->setAddress($data['address'] ?? null)
            ->setZipCode($data['zipCode'] ?? null)
            ->setCity($data['city'] ?? null);

        $after = [$user->getPhone(), $user->getAddress(), $user->getZipCode(), $user->getCity()];
        if ($before === $after) {
            return false;
        }

        $this->users->save($user);

        return true;
    }

    /**
     * @param array<string, mixed> $data posted fields: preferredAirport, defaultCabin, emailNotifications, departureReminder
     */
    public function updatePreferences(User $user, array $data): void
    {
        $airport = (string) ($data['preferredAirport'] ?? '');
        $cabin = (string) ($data['defaultCabin'] ?? '');

        // Only values offered by the form are accepted.
        $user
            ->setPreferredAirport(isset(TravelPreference::AIRPORTS[$airport]) ? $airport : null)
            ->setDefaultCabin(isset(TravelPreference::CABINS[$cabin]) ? $cabin : TravelPreference::DEFAULT_CABIN)
            ->setEmailNotifications(isset($data['emailNotifications']))
            ->setDepartureReminder(isset($data['departureReminder']));

        $this->users->save($user);
    }
}
