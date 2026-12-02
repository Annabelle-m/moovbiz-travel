<?php

namespace App\Account\Service;

use App\Account\Entity\User;
use App\Account\Exception\InvalidUserDataException;
use App\Account\Entity\Company;
use App\Account\Entity\Team;
use App\Account\Repository\TeamRepository;
use App\Account\Repository\UserRepository;
use App\Booking\Service\BookingApprovalPolicy;
use App\Shared\Constant\Limit;
use App\Shared\Constant\Role;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Admin use cases on accounts: invite a collaborator, edit a profile. */
final class UserManagementService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly InvitationMailer $invitationMailer,
        private readonly TeamRepository $teams,
    ) {
    }

    /** @return User[] */
    public function all(): array
    {
        return $this->users->findAll();
    }

    /** True when the address belongs to another account than $excludeId (used by the live check). */
    public function emailTaken(string $email, int $excludeId = 0): bool
    {
        $email = mb_strtolower(trim($email));
        $user = $email !== '' ? $this->users->findOneByEmail($email) : null;

        return $user !== null && $user->getId() !== $excludeId;
    }

    /** @return Team[] teams a collaborator of this company can belong to */
    public function teamsOf(?Company $company): array
    {
        return $company ? $this->teams->findByCompany($company) : [];
    }

    /** @return User[] */
    public function admins(): array
    {
        return $this->users->findAdmins();
    }

    /**
     * Creates the account and e-mails the invitation (link valid for the invitation period).
     *
     * @param array<string, mixed> $data posted form fields
     *
     * @throws InvalidUserDataException
     */
    public function invite(array $data, User $inviter): User
    {
        $lastName = $this->text($data, 'lastName');
        $firstName = $this->text($data, 'firstName');
        $birthDate = $this->text($data, 'birthDate');
        $email = mb_strtolower($this->text($data, 'email'));

        if (!$lastName || !$firstName || !$birthDate || !$email) {
            throw new InvalidUserDataException('Tous les champs obligatoires doivent être renseignés.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidUserDataException('Adresse e-mail invalide.');
        }
        // An e-mail address can only be linked to one account.
        if ($this->users->findOneByEmail($email)) {
            throw new InvalidUserDataException('Cette adresse e-mail est déjà associée à un compte : l’invitation n’a pas été envoyée.');
        }

        $user = (new User())
            ->setLastName($lastName)
            ->setFirstName($firstName)
            ->setEmail($email)
            ->setBirthDate(new \DateTime($birthDate))
            ->setIsActive(isset($data['isActive']))
            ->setMustChangePassword(true)
            ->setBudget((int) ($data['budget'] ?? 0))
            ->setCompany($inviter->getCompany()); // the invited collaborator joins the inviting admin's company

        $this->applyContact($user, $data);
        $this->applyReferent($user, $data, onlyAdmins: true);
        $this->applyTeam($user, $data);

        // The invited user picks his own password through the link: until then the account
        // holds a random, never-disclosed password.
        $user->setPassword($this->passwordHasher->hashPassword($user, $this->randomSecret()));
        $resetToken = $this->randomSecret();
        $user
            ->setResetToken($resetToken)
            ->setResetTokenExpiresAt((new \DateTime())->modify('+' . Limit::INVITATION_VALIDITY_HOURS . ' hours'));

        $this->users->save($user);
        $this->invitationMailer->send($user, $resetToken);

        return $user;
    }

    /**
     * @param array<string, mixed> $data posted form fields
     *
     * @throws InvalidUserDataException
     */
    public function update(User $user, array $data, User $actor): void
    {
        $email = mb_strtolower($this->text($data, 'email'));
        $existing = $this->users->findOneByEmail($email);
        if ($existing && $existing->getId() !== $user->getId()) {
            throw new InvalidUserDataException('Cette adresse e-mail est déjà associée à un compte.');
        }

        // Booking rules: cap per trip, validation on every booking (default) or automatic threshold.
        $tripCap = $this->optionalInt($data, 'tripCap');
        $requiresValidation = isset($data['requiresValidation']);
        $threshold = $this->optionalInt($data, 'autoValidationThreshold');
        $error = BookingApprovalPolicy::validateSettings($tripCap, $requiresValidation, $threshold);
        if ($error !== null) {
            throw new InvalidUserDataException($error);
        }

        // Nobody can lock himself out by deactivating his own account.
        $wantsActive = isset($data['isActive']);
        if (!$wantsActive && $user === $actor) {
            throw new InvalidUserDataException('Vous ne pouvez pas désactiver votre propre compte.');
        }

        $user
            ->setLastName($this->text($data, 'lastName'))
            ->setFirstName($this->text($data, 'firstName'))
            ->setEmail($email)
            ->setBudget((int) ($data['budget'] ?? 0)) // only administrators can allocate it
            ->setTripCap($tripCap)
            ->setRequiresValidation($requiresValidation)
            ->setAutoValidationThreshold($requiresValidation ? null : $threshold)
            ->setIsActive($wantsActive);

        if (!empty($data['birthDate'])) {
            $user->setBirthDate(new \DateTime($data['birthDate']));
        }
        $this->applyContact($user, $data);
        $this->applyReferent($user, $data, onlyAdmins: false);
        $this->applyTeam($user, $data);

        $this->users->save($user);
    }

    /** @param array<string, mixed> $data */
    private function applyContact(User $user, array $data): void
    {
        $phone = $data['phone'] ?? null;
        $user
            ->setPhone($phone !== null && $phone !== '' ? (int) $phone : null)
            ->setAddress($data['address'] ?? null)
            ->setZipCode($data['zipCode'] ?? null)
            ->setCity($data['city'] ?? null);
    }

    /** @param array<string, mixed> $data */
    private function applyReferent(User $user, array $data, bool $onlyAdmins): void
    {
        $referentId = $data['referentAdmin'] ?? null;
        $referent = $referentId ? $this->users->find($referentId) : null;

        if ($onlyAdmins && $referent && !$referent->isAdmin()) {
            $referent = null;
        }
        $user->setReferentAdmin($referent);
    }

    /** The team must belong to the user's company, otherwise it is ignored. */
    private function applyTeam(User $user, array $data): void
    {
        $teamId = (int) ($data['team'] ?? 0);
        $team = $teamId ? $this->teams->find($teamId) : null;

        if ($team && $team->getCompany() !== $user->getCompany()) {
            $team = null;
        }
        $user->setTeam($team);
    }

    /** @param array<string, mixed> $data */
    private function text(array $data, string $key): string
    {
        return trim((string) ($data[$key] ?? ''));
    }

    /** @param array<string, mixed> $data */
    private function optionalInt(array $data, string $key): ?int
    {
        $raw = $this->text($data, $key);

        return $raw !== '' ? (int) $raw : null;
    }

    private function randomSecret(): string
    {
        return bin2hex(random_bytes(Limit::RESET_TOKEN_BYTES));
    }
}
