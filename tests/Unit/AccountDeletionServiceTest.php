<?php

namespace App\Tests\Unit;

use App\Account\Entity\User;
use App\Account\Exception\LastAdminException;
use App\Account\Repository\UserRepository;
use App\Account\Service\AccountDeletionService;
use App\Booking\Repository\BookingRepository;
use App\Booking\Service\BookingWorkflowService;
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
            $this->createMock(BookingRepository::class),
            (new \ReflectionClass(BookingWorkflowService::class))->newInstanceWithoutConstructor(),
        );

        $this->expectException(LastAdminException::class);
        $service->delete($admin);
    }
}
