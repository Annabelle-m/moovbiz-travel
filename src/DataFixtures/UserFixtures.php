<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        // ===== ADMIN =====
        $admin = new User();
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setEmail('admin@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setIsActive(true);
        $admin->setBirthDate(new \DateTime('1985-01-01'));
        $admin->setBudget(5000);
        $admin->setCreatedAt(new \DateTimeImmutable());
        $admin->setUpdatedAt(new \DateTimeImmutable());
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'adminpassword')
        );
        $manager->persist($admin);

        // ===== CONSULTANT =====
        $user = new User();
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setEmail('consultant@example.com');
        $user->setRoles(['ROLE_CONSULTANT']);
        $user->setIsActive(true);
        $user->setBirthDate(new \DateTime('1995-08-14'));
        $user->setBudget(2500);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setUpdatedAt(new \DateTimeImmutable());
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'consultantpassword')
        );
        $manager->persist($user);


        // ===== TRAVELLER =====
        $user = new User();
        $user->setFirstName('Jane');
        $user->setLastName('Doe');
        $user->setEmail('traveller@example.com');
        $user->setRoles(['ROLE_TRAVELLER']);
        $user->setIsActive(true);
        $user->setBirthDate(new \DateTime('1995-11-08'));
        $user->setBudget(2500);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setUpdatedAt(new \DateTimeImmutable());
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'travellerpassword')
        );
        $manager->persist($user);

        $manager->flush();
    }
}
