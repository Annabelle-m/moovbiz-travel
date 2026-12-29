<?php

namespace App\DataFixtures;

use App\Account\Entity\Company;
use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Budget\Entity\Budget;
use App\Shared\Constant\Role;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Fictitious collaborators, bookings and budgets, to preview the screens.
 *
 * Always load with --append, otherwise the whole database is purged:
 *   APP_ENV=dev php bin/console doctrine:fixtures:load --group=demo --append
 *
 * Demo accounts use the DEMO_PASSWORD environment variable, or a random password.
 */
class DemoFixtures extends Fixture implements FixtureGroupInterface
{
    private const EMAIL_DOMAIN = '@demo.example.com';

    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public static function getGroups(): array
    {
        return ['demo'];
    }

    public function load(ObjectManager $manager): void
    {
        if ($this->users->findOneByEmail('camille.martin' . self::EMAIL_DOMAIN)) {
            return; // already loaded
        }

        $admin = $this->users->findAdmins()[0] ?? null;
        if (!$admin) {
            return; // full load on an empty database: AppFixtures brings its own demo accounts
        }

        $company = $admin->getCompany();
        if (!$company) {
            $company = (new Company())
                ->setNameCompany('Société Démo')
                ->setAddress('10 rue de la Paix')
                ->setZipCode('75002')
                ->setCity('Paris')
                ->setEmail('contact' . self::EMAIL_DOMAIN)
                ->setPhone('0102030405');
            $manager->persist($company);
            $admin->setCompany($company);
        }

        $password = getenv('DEMO_PASSWORD') ?: bin2hex(random_bytes(16));

        // first name, last name, city, budget, active
        $people = [
            'camille' => ['Camille', 'Martin', 'Paris', 4000, true],
            'sacha' => ['Sacha', 'Bernard', 'Lyon', 3000, true],
            'alex' => ['Alex', 'Dubois', 'Nantes', 2500, true],
            'charlie' => ['Charlie', 'Petit', 'Lille', 5000, true],
            'lou' => ['Lou', 'Moreau', 'Bordeaux', 1500, true],
            'noa' => ['Noa', 'Leroy', 'Toulouse', 0, false], // waiting for activation
        ];

        $collaborators = ['admin' => $admin];
        foreach ($people as $key => [$first, $last, $city, $budget, $active]) {
            $user = (new User())
                ->setFirstName($first)
                ->setLastName($last)
                ->setEmail(strtolower("$first.$last") . self::EMAIL_DOMAIN)
                ->setBirthDate(new \DateTime('1990-05-14'))
                ->setCity($city)
                ->setRoles([Role::CONSULTANT])
                ->setIsActive($active)
                ->setMustChangePassword(false)
                ->setBudget($budget)
                ->setReferentAdmin($admin)
                ->setCompany($company);
            $user->setPassword($this->passwordHasher->hashPassword($user, $password));
            $manager->persist($user);
            $collaborators[$key] = $user;
        }

        // traveller, from, to, days from today, nights (0 = one way), class, amount, status
        $trips = [
            ['camille', 'Paris', 'Lyon', -75, 2, 'Économique', 270, Status::APPROVED],
            ['camille', 'Paris', 'Berlin', 12, 3, 'Premium', 1210, Status::APPROVED],
            ['camille', 'Paris', 'Madrid', 40, 2, 'Économique', 310, Status::PENDING],
            ['sacha', 'Lyon', 'Bruxelles', -30, 1, 'Économique', 250, Status::APPROVED],
            ['sacha', 'Lyon', 'Londres', 8, 0, 'Affaires', 820, Status::PENDING],
            ['alex', 'Nantes', 'Marseille', -12, 0, 'Économique', 150, Status::CANCELLED],
            ['alex', 'Nantes', 'Rome', 25, 4, 'Économique', 290, Status::APPROVED],
            ['charlie', 'Lille', 'New York', 55, 5, 'Affaires', 1750, Status::PENDING],
            ['charlie', 'Lille', 'Genève', -50, 1, 'Premium', 1180, Status::APPROVED],
            ['lou', 'Bordeaux', 'Lisbonne', 18, 2, 'Premium', 1300, Status::REJECTED],
            ['lou', 'Bordeaux', 'Paris', 3, 0, 'Économique', 120, Status::APPROVED],
            ['admin', 'Paris', 'Barcelone', 15, 2, 'Économique', 280, Status::APPROVED],
            ['admin', 'Paris', 'Amsterdam', -20, 1, 'Économique', 260, Status::APPROVED],
        ];

        $years = [(int) date('Y') => true];
        foreach ($trips as $i => [$who, $from, $to, $offset, $nights, $class, $amount, $status]) {
            $departure = new \DateTimeImmutable(sprintf('today %+d days', $offset));
            $created = min($departure->modify('-10 days'), new \DateTimeImmutable());
            $years[(int) $departure->format('Y')] = true;

            $booking = (new Booking())
                ->setDepartureCity($from)
                ->setArrivalCity($to)
                ->setDepartureDate($departure)
                ->setArrivalDate($departure)
                ->setDepartureTime('10:00')
                ->setArrivalTime('11:30')
                ->setOutboundAirline('Air Demo')
                ->setOutboundFlightNumber('AD' . (101 + $i))
                ->setTravelClass($class)
                ->setAmount($amount)
                ->setStatus($status)
                ->setCreatedAt($created)
                ->setUpdatedAt($created)
                ->setUser($collaborators[$who]);

            if ($nights > 0) {
                $return = $departure->modify("+$nights days");
                $booking
                    ->setReturnCity($to)
                    ->setArrivalReturnCity($from)
                    ->setReturnDate($return)
                    ->setArrivalReturnDate($return)
                    ->setReturnTime('18:00')
                    ->setArrivalReturnTime('19:30')
                    ->setInboundAirline('Air Demo')
                    ->setInboundFlightNumber('AD' . (201 + $i));
            }
            $manager->persist($booking);
        }

        $manager->flush(); // the company needs an id before looking up its budgets

        $budgets = $manager->getRepository(Budget::class);
        foreach (array_keys($years) as $year) {
            $budget = $budgets->getOrCreateYearBudget($company, $year);
            if ($budget->getAmountTotal() <= 0) {
                $budget->setAmountTotal(20000);
                $budgets->save($budget);
            }
        }
    }
}
