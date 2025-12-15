<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Création d'un admin
        $admin = new User();
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setEmail('admin@example.com');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setIsActive(true);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, 'adminpassword')
        );

        $manager->persist($admin);

        // Création d'un utilisateur standard
        $user = new User();
        $user->setFirstName('John');
        $user->setLastName('Doe');
        $user->setEmail('user@example.com');
        $user->setRoles([]); // Aucun rôle par défaut
        $user->setIsActive(false);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, 'userpassword')
        );

        $manager->persist($user);

        $manager->flush();
    }
}
