<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_CONSULTANT')]
class BookingListController extends AbstractController
{
    /**
     * Affiche toutes les réservations de l'utilisateur connecté
     */
    #[Route('/list', name: 'booking_list')]
    #[IsGranted('ROLE_CONSULTANT')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $today = new \DateTimeImmutable();

        $bookingRepo = $em->getRepository(Booking::class);

        // ===== Réservations à venir =====
        $upcomingBookings = $bookingRepo->createQueryBuilder('booking')
            ->where('booking.user = :user')
            ->andWhere('booking.departureDate >= :today')
            ->andWhere('booking.status NOT IN (:excludedStatuses)')
            ->setParameter('user', $user)
            ->setParameter('today', $today)
            ->setParameter('excludedStatuses', [Status::PASSED])
            ->orderBy('booking.departureDate', 'ASC')
            ->getQuery()
            ->getResult();

        // ===== Réservations passées =====
        $pastBookings = $bookingRepo->createQueryBuilder('booking')
            ->where('booking.user = :user')
            ->andWhere('(booking.returnDate IS NOT NULL AND booking.returnDate < :today) OR booking.status = :passed')
            ->andWhere('booking.status = :passed')
            ->setParameter('user', $user)
            ->setParameter('today', $today)
            ->setParameter('passed', Status::PASSED)
            ->orderBy('booking.returnDate', 'DESC')
            ->getQuery()
            ->getResult();

        // ===== Réservations annulées =====
        $cancelledBookings = $bookingRepo->findBy(
            ['user' => $user, 'status' => Status::CANCELLED],
            ['departureDate' => 'DESC']
        );

        return $this->render('booking/booking_list.html.twig', [
            'upcomingBookings' => $upcomingBookings,
            'pastBookings' => $pastBookings,
            'cancelledBookings' => $cancelledBookings,
        ]);
    }
}
