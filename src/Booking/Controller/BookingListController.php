<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: 'ROLE_CONSULTANT')]
class BookingListController extends AbstractController
{
    /**
     * Affiche toutes les réservations de l'utilisateur connecté
     */
    #[Route(path: '/list', name: 'booking_list')]
    #[IsGranted(attribute: 'ROLE_CONSULTANT')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $today = new \DateTimeImmutable();

        $bookingRepo = $em->getRepository(className: Booking::class);

        // ===== Réservations à venir =====
        $upcomingBookings = $bookingRepo->createQueryBuilder(alias: 'booking')
            ->where('booking.user = :user')
            ->andWhere('booking.departureDate >= :today')
            ->andWhere('booking.status NOT IN (:excludedStatuses)')
            ->setParameter('user', $user)
            ->setParameter('today', $today)
            ->setParameter('excludedStatuses',[Status::PASSED])
            ->orderBy('booking.departureDate', 'ASC')
            ->getQuery()
            ->getResult();

        // ===== Réservations passées =====
        $pastBookings = $bookingRepo->createQueryBuilder(alias: 'booking')
            ->where('booking.user = :user')
            ->andWhere('(booking.returnDate IS NOT NULL AND booking.returnDate < :today) OR booking.status = :passed')
            ->andWhere('booking.status = :passed')
            ->setParameter('user', value: $user)
            ->setParameter('today', value: $today)
            ->setParameter('passed', value: Status::PASSED)
            ->orderBy('booking.returnDate', 'DESC')
            ->getQuery()
            ->getResult();

        // ===== Réservations annulées =====
        $cancelledBookings = $bookingRepo->findBy(
            criteria: ['user' => $user, 'status' => Status::CANCELLED],
            orderBy: ['departureDate' => 'DESC']
        );

        // =============================
        // Détermination du layout selon le rôle
        // =============================
        $isAdmin = $this->isGranted(attribute: 'ROLE_ADMIN');

        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? 'admin_dashboard'
            : 'consultant_dashboard';

        return $this->render(view: 'booking/booking_list.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'upcomingBookings' => $upcomingBookings,
            'pastBookings' => $pastBookings,
            'cancelledBookings' => $cancelledBookings,
        ]);
    }
}
