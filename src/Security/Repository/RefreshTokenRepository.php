<?php

namespace App\Security\Repository;

use App\Security\Entity\RefreshToken;
use App\Account\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RefreshToken>
 */
class RefreshTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefreshToken::class);
    }

    /** Verrou en écriture : deux rafraîchissements simultanés ne peuvent pas consommer le même token. À appeler dans une transaction. */
    public function findOneByHashForUpdate(string $hash): ?RefreshToken
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.tokenHash = :h')
            ->setParameter('h', $hash)
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }

    public function findOneByHash(string $hash): ?RefreshToken
    {
        return $this->findOneBy(['tokenHash' => $hash]);
    }

    public function revokeFamily(string $familyId, \DateTimeImmutable $now): int
    {
        return $this->createQueryBuilder('t')
            ->update()
            ->set('t.revokedAt', ':now')
            ->where('t.familyId = :f')
            ->andWhere('t.revokedAt IS NULL')
            ->setParameter('now', $now)
            ->setParameter('f', $familyId)
            ->getQuery()
            ->execute();
    }

    public function revokeAllForUser(User $user, \DateTimeImmutable $now): int
    {
        return $this->createQueryBuilder('t')
            ->update()
            ->set('t.revokedAt', ':now')
            ->where('t.user = :u')
            ->andWhere('t.revokedAt IS NULL')
            ->setParameter('now', $now)
            ->setParameter('u', $user)
            ->getQuery()
            ->execute();
    }

    /** Supprime les tokens expirés, ou révoqués avant $before. */
    public function purge(\DateTimeImmutable $now, \DateTimeImmutable $revokedBefore): int
    {
        return $this->createQueryBuilder('t')
            ->delete()
            ->where('t.expiresAt < :now')
            ->orWhere('t.revokedAt IS NOT NULL AND t.revokedAt < :rb')
            ->setParameter('now', $now)
            ->setParameter('rb', $revokedBefore)
            ->getQuery()
            ->execute();
    }
}
