<?php

namespace App\DataFixtures;

use App\Entity\Travel;
use App\Entity\User;
use App\Enum\Status;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class TravelFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        // Récupère un utilisateur existant
        $user = $manager->getRepository(User::class)->findOneBy(['email' => 'user@example.com']);
        if (!$user) {
            throw new \Exception('Aucun utilisateur trouvé pour associer les voyages.');
        }

        // ===== Création de voyages =====
        $travelsData = [
            [
                'origin' => 'Paris',
                'destination' => 'New York',
                'departure' => '2026-10-14',
                'return' => '2026-10-21',
                'airline' => 'Air France',
                'flightNumber' => 'AF0124',
                'travelClass' => 'Business',
                'status' => Status::REJECTED,
                'amount' => '1700.00'
            ],
            [
                'origin' => 'Paris',
                'destination' => 'Tokyo',
                'departure' => '2026-11-05',
                'return' => '2026-11-12',
                'airline' => 'Air France',
                'flightNumber' => 'AF3427',
                'travelClass' => 'Économie',
                'status' => Status::PENDING,
                'amount' => '2200.00'
            ],
            [
                'origin' => 'Paris',
                'destination' => 'Londres',
                'departure' => '2025-09-01',
                'return' => '2025-09-05',
                'airline' => 'Air France',
                'flightNumber' => 'AF4309',
                'travelClass' => 'Économie',
                'status' => Status::PASSED,
                'amount' => '350.00'
            ],
            [
                'origin' => 'Bordeaux',
                'destination' => 'Lyon',
                'departure' => '2026-05-01',
                'return' => '2026-05-05',
                'airline' => 'Easyjet',
                'flightNumber' => 'U21625',
                'travelClass' => 'Économie',
                'status' => Status::APPROVED,
                'amount' => '30.00'
            ],
            [
                'origin' => 'Paris',
                'destination' => 'Bordeaux',
                'departure' => '2026-04-27',
                'return' => '2026-04-30',
                'airline' => 'Air France',
                'flightNumber' => 'AF9923',
                'travelClass' => 'Économie',
                'status' => Status::APPROVED,
                'amount' => '120.00'
            ],
            [
                'origin' => 'Paris',
                'destination' => 'Bordeaux',
                'departure' => '2026-04-26',
                'return' => '2026-04-29',
                'airline' => 'Air France',
                'flightNumber' => 'AF9923',
                'travelClass' => 'Économie',
                'status' => Status::CANCELLED,
                'amount' => '120.00'
            ],
        ];

        foreach ($travelsData as $data) {
            $travel = new Travel();
            $travel->setOrigin($data['origin']);
            $travel->setDestination($data['destination']);
            $travel->setDateDeparture(new \DateTime($data['departure']));
            $travel->setDateReturn(new \DateTime($data['return']));
            $travel->setAirline($data['airline']);
            $travel->setFlightNumber($data['flightNumber']);
            $travel->setTravelClass($data['travelClass']);
            $travel->setStatus($data['status']);
            $travel->setAmount($data['amount']);
            $travel->setCreatedAt(new \DateTimeImmutable());
            $travel->setUpdatedAt(new \DateTimeImmutable());
            $travel->setUser($user);

            $manager->persist($travel);
        }

        $manager->flush();
    }
}
