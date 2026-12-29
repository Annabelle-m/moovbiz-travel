<?php

namespace App\DataFixtures;

use App\Account\Entity\Company;
use App\Account\Entity\User;
use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Budget\Entity\Budget;
use App\Shared\Constant\Role;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Demo accounts, budget and bookings. Development only: the password is public. */
class AppFixtures extends Fixture implements DependentFixtureInterface
{
    public const DEMO_PASSWORD = 'Voyage-Demo-2026!';

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function getDependencies(): array
    {
        return [CompanyFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $company = $this->getReference('my_company', Company::class);

        $admin = $this->user('admin@moovbiz.test', 'Alice', 'Martin', Role::ADMIN, $company);
        $camille = $this->user('camille@moovbiz.test', 'Camille', 'Durand', Role::CONSULTANT, $company)
            ->setReferentAdmin($admin)->setBudget(3000)->setTripCap(1500);
        // Bookings up to 300 € are approved automatically.
        $hugo = $this->user('hugo@moovbiz.test', 'Hugo', 'Bernard', Role::CONSULTANT, $company)
            ->setReferentAdmin($admin)->setBudget(1000)->setTripCap(800)
            ->setRequiresValidation(false)->setAutoValidationThreshold(300);

        $budget = (new Budget())->setCompany($company)->setYear((int) date('Y'))
            ->setMonth(Budget::ANNUAL_MONTH)->setAmountTotal(20000);

        foreach ([
            $admin, $camille, $hugo, $budget,
            $this->booking($camille, 'Rome, Italie (FCO)', '+14 days', 245, Status::PENDING),
            $this->booking($camille, 'Milan, Italie (MXP)', '+30 days', 260, Status::APPROVED),
            $this->booking($camille, 'Nice, France (NCE)', '+45 days', 250, Status::CANCELLED),
            $this->booking($hugo, 'Londres, Royaume-Uni (LHR)', '-20 days', 245, Status::APPROVED),
            $this->booking($hugo, 'New York, États-Unis (JFK)', '+60 days', 780, Status::REJECTED),
        ] as $entity) {
            $manager->persist($entity);
        }
        $manager->flush();
    }

    private function user(string $email, string $firstName, string $lastName, string $role, Company $company): User
    {
        $user = (new User())->setEmail($email)->setFirstName($firstName)->setLastName($lastName)
            ->setBirthDate(new \DateTime('1990-05-15'))->setRoles([$role])->setCompany($company)
            ->setIsActive(true)->setMustChangePassword(false);

        return $user->setPassword($this->passwordHasher->hashPassword($user, self::DEMO_PASSWORD));
    }

    private function booking(User $user, string $destination, string $departure, float $amount, Status $status): Booking
    {
        $origin = 'Paris, France (CDG)';
        $out = new \DateTimeImmutable($departure . ' midnight');
        $back = $out->modify('+2 days');
        $now = new \DateTimeImmutable();

        return (new Booking())->setUser($user)
            ->setDepartureCity($origin)->setArrivalCity($destination)->setDepartureDate($out)->setArrivalDate($out)
            ->setDepartureTime('10:00')->setArrivalTime('11:00')
            ->setOutboundAirline('Air Demo')->setOutboundFlightNumber('AD101')
            ->setReturnCity($destination)->setArrivalReturnCity($origin)->setReturnDate($back)->setArrivalReturnDate($back)
            ->setReturnTime('21:00')->setArrivalReturnTime('22:00')
            ->setInboundAirline('SkyFly')->setInboundFlightNumber('SF101')
            ->setTravelClass('Économique')->setAmount($amount)->setStatus($status)
            ->setCreatedAt($now)->setUpdatedAt($now);
    }
}
