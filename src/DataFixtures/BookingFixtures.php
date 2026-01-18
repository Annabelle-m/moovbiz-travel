<?php

namespace App\DataFixtures;

use App\Entity\Booking;
use App\Entity\Travel;
use App\Entity\User;
use App\Enum\Status;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class BookingFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [
            TravelFixtures::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        // Récupère l'utilisateur pour les bookings
        $user = $manager->getRepository(User::class)->findOneBy(['email' => 'user@example.com']);
        if (!$user) {
            throw new \Exception('Aucun utilisateur trouvé pour les bookings.');
        }

        // Récupère tous les voyages existants
        $travels = $manager->getRepository(Travel::class)->findAll();

        foreach ($travels as $travel) {
            $booking = new Booking();
            $booking->setUser($user);
            $booking->setTravel($travel);

            $booking->setDepartureDate(
                \DateTimeImmutable::createFromMutable($travel->getDateDeparture())
            );
            $booking->setReturnDate(
                \DateTimeImmutable::createFromMutable($travel->getDateReturn())
            );


            $booking->setTravelClass($travel->getTravelClass());
            $booking->setAirline($travel->getAirline());
            $booking->setFlightNumber($travel->getFlightNumber());
            $booking->setAmount($travel->getAmount());
            $booking->setStatus($travel->getStatus());
            $booking->setCreatedAt(new \DateTimeImmutable());
            $booking->setUpdatedAt(new \DateTimeImmutable());

            $manager->persist($booking);
        }

        $manager->flush();
    }
}
