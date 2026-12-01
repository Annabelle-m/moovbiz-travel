<?php

namespace App\Account\Repository;

use App\Account\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function findOneByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => mb_strtolower(trim($email))]);
    }

    public function findOneByResetToken(string $token): ?User
    {
        return $this->findOneBy(['resetToken' => $token]);
    }

    /** @return User[] accounts holding the admin role */
    public function findAdmins(): array
    {
        return array_values(array_filter(
            $this->findAll(),
            static fn (User $user): bool => $user->isAdmin()
        ));
    }
}
