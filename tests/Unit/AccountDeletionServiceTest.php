<?php

namespace App\Tests\Unit;

use App\Entity\User;
use App\Exception\LastAdminException;
use App\Repository\UserRepository;
use App\Service\AccountDeletionService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountDeletionServiceTest extends TestCase
{
    public function testLastActiveAdminCannotBeDeleted(): void
    {
        $admin = (new User())->setRoles(['ROLE_ADMIN'])->setIsActive(true);

        $users = $this->createMock(UserRepository::class);
        $users->method('findAll')->willReturn([$admin]);

        $service = new AccountDeletionService(
            $this->createMock(EntityManagerInterface::class),
            $users,
            $this->createMock(UserPasswordHasherInterface::class),
        );

        $this->expectException(LastAdminException::class);
        $service->delete($admin);
    }
}
