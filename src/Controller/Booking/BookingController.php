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
class BookingController extends AbstractController
{
    /**
     * Affiche toutes les réservations de l'utilisateur connecté
     */
    #[Route('/list', name: 'booking_list')]
    #[IsGranted('ROLE_USER')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $today = new \DateTimeImmutable();

        $bookingRepo = $em->getRepository(Booking::class);

        // ===== Réservations à venir =====
        $upcomingBookings = $bookingRepo->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.departureDate >= :today')
            ->andWhere('b.status != :cancelled')
            ->setParameter('user', $user)
            ->setParameter('today', $today)
            ->setParameter('cancelled', Status::CANCELLED)
            ->orderBy('b.departureDate', 'ASC')
            ->getQuery()
            ->getResult();

        // ===== Réservations passées =====
        $pastBookings = $bookingRepo->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('(b.returnDate IS NOT NULL AND b.returnDate < :today) OR b.status = :passed')
            ->andWhere('b.status != :cancelled')
            ->setParameter('user', $user)
            ->setParameter('today', $today)
            ->setParameter('passed', Status::PASSED)
            ->setParameter('cancelled', Status::CANCELLED)
            ->orderBy('b.returnDate', 'DESC')
            ->getQuery()
            ->getResult();

        // ===== Réservations annulées =====
        $cancelledBookings = $bookingRepo->findBy(
            ['user' => $user, 'status' => Status::CANCELLED],
            ['departureDate' => 'DESC']
        );

        // ===== Rendu du template avec toutes les données =====
        return $this->render('booking/booking_list.html.twig', [
            'upcomingBookings' => $upcomingBookings,
            'pastBookings' => $pastBookings,
            'cancelledBookings' => $cancelledBookings,
        ]);
    }

    #[Route('/home', name: 'booking_index')]
    public function bookingList(): Response
    {
        return $this->render('booking/booking_index.html.twig');
    }

    #[Route('/new', name: 'booking_new')]
    public function new(): Response
    {
        return $this->render('booking/new_booking.html.twig');
    }

    #[Route('/{id}', name: 'booking_show')]
    public function show(int $id): Response
    {
        return $this->render('booking/booking_show.html.twig', ['id' => $id]);
    }

    #[Route('/new/request', name: 'new_booking_request')]
    public function newBookingRequest(): Response
    {
        return $this->render('booking/travel_request_form.html.twig');
    }
}
