<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Enum\Status;
use App\Booking\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/admin/bookings')]
#[IsGranted(attribute: 'ROLE_ADMIN')]
class BookingPendingAdminController extends AbstractController
{
    #[Route(path: '/pending', name: 'admin_pending_bookings', methods: ['GET'])]
    public function index(BookingRepository $bookingRepository): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user || !$user->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        // Récupère UNIQUEMENT les réservations en attente
        $bookings = $bookingRepository->findByCompanyAndStatus(
            $user->getCompany(),
            Status::PENDING
        );

        return $this->render(view: 'booking/booking_pending_admin.html.twig', parameters: [
            'layout' => 'dashboard/admin/dashboard_layout.html.twig',
            'bookings' => $bookings,
        ]);
    }
}
