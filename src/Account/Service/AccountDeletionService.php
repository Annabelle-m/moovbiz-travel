<?php

namespace App\Account\Service;

use App\Booking\Entity\Booking;
use App\Account\Entity\User;
use App\Booking\Enum\Status;
use App\Account\Exception\LastAdminException;
use App\Account\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use App\Shared\Constant\Limit;

/**
 * GDPR account erasure.
 *
 * Personal data is erased and the row is anonymised instead of being removed: bookings keep a valid
 * foreign key so accounting records can be retained for the legal period. Upcoming bookings are cancelled.
 */
final class AccountDeletionService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $users,
        private UserPasswordHasherInterface $hasher,
    ) {
    }

    /** @throws LastAdminException */
    public function delete(User $user): void
    {
        if ($user->isAdmin() && $user->isActive() && $this->countActiveAdmins() <= 1) {
            throw new LastAdminException('Impossible de supprimer le dernier administrateur actif.');
        }

        $this->em->wrapInTransaction(function () use ($user): void {
            $now = new \DateTimeImmutable();

            $this->em->createQueryBuilder()
                ->update(Booking::class, 'b')
                ->set('b.status', ':cancelled')
                ->set('b.updatedAt', ':now')
                ->where('b.user = :user')
                ->andWhere('b.status IN (:cancellable)')
                ->andWhere('b.departureDate > :now')
                ->setParameter('cancelled', Status::CANCELLED)
                ->setParameter('cancellable', [Status::PENDING, Status::APPROVED, Status::UPCOMING])
                ->setParameter('user', $user)
                ->setParameter('now', $now)
                ->getQuery()
                ->execute();

            $this->anonymise($user, $now);
            $this->em->flush();
        });
    }

    private function anonymise(User $user, \DateTimeImmutable $now): void
    {
        $user
            ->setFirstName('Compte')
            ->setLastName('supprimé')
            ->setEmail(sprintf('deleted-%d-%s@deleted.invalid', $user->getId(), bin2hex(random_bytes(4))))
            ->setBirthDate(new \DateTime('1900-01-01'))
            ->setPhone(null)
            ->setAddress(null)
            ->setZipCode(null)
            ->setCity(null)
            ->setBudget(0)
            ->setRoles([])
            ->setIsActive(false)
            ->setMustChangePassword(true)
            ->setResetToken(null)
            ->setResetTokenExpiresAt(null)
            ->setReferentAdmin(null)
            ->setUpdatedAt($now)
            ->setPassword($this->hasher->hashPassword($user, bin2hex(random_bytes(Limit::RANDOM_PASSWORD_BYTES))));
    }

    private function countActiveAdmins(): int
    {
        $count = 0;
        foreach ($this->users->findAll() as $candidate) {
            if ($candidate->isAdmin() && $candidate->isActive()) {
                ++$count;
            }
        }

        return $count;
    }
}
