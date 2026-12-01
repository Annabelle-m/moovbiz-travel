<?php

namespace App\Tests\Controller;

use App\Booking\Entity\Booking;
use App\Account\Entity\User;
use App\Booking\Enum\Status;
use PHPUnit\Framework\TestCase;

class BookingStatusTest extends TestCase
{
    // ===== TEST PROFIL ADMIN =====
    public function testStatusIsApprovedWhenUserIsAdmin(): void
    {
        // Création d'un utilisateur ADMIN
        $admin = new User();
        $admin->setRoles(['ROLE_ADMIN']);

        // Création d'une réservation liée à l'utilisateur
        $booking = new Booking();
        $booking->setUser($admin);

        // Simulation de la logique métier
        if (in_array('ROLE_ADMIN', $admin->getRoles(), true)) {
            $booking->setStatus(Status::APPROVED);
        } else {
            $booking->setStatus(Status::PENDING);
        }

        // Assertion
        $this->assertEquals(Status::APPROVED, $booking->getStatus());
    }

    // ===== TEST PROFIL CONSULTANT =====
    public function testStatusIsPendingWhenUserIsConsultant(): void
{
    // Création d'un utilisateur CONSULTANT
    $user = new User();
    $user->setRoles(['ROLE_CONSULTANT']);

    // Création d'une réservation
    $booking = new Booking();
    $booking->setUser($user);

    // Logique métier
    if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
        $booking->setStatus(Status::APPROVED);
    } else {
        $booking->setStatus(Status::PENDING);
    }

    // Assertion
    $this->assertEquals(Status::PENDING, $booking->getStatus());
}

}
