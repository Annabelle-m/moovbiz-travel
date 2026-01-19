<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Enum\Status;
use App\Service\FlightSimulation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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

    #[Route('/new', name: 'new_booking')]
    public function new(): Response
    {
        return $this->render('booking/new_booking.html.twig');
    }

    #[Route('/new/request', name: 'new_booking_request')]
    public function newBookingRequest(): Response
    {
        return $this->render('booking/travel_request_form.html.twig', [
            'upcomingBookings' => [],
        ]);
    }

   #[Route('/results', name: 'booking_results', methods: ['GET', 'POST'])]
public function results(Request $request, FlightSimulation $flightSimulation): Response
{
    if ($request->isMethod('POST')) {
        // Récupération des données du formulaire
        $tripType = $request->request->get('trip_type', 'roundtrip');
        $departure = $request->request->get('origin', 'Paris');
        $arrival = $request->request->get('arrival', 'Londres');
        $departureDate = $request->request->get('date_departure', (new \DateTime())->format('Y-m-d'));
        $returnDate = $request->request->get('date_return', (new \DateTime())->modify('+1 day')->format('Y-m-d'));
        $travelClass = $request->request->get('travel_class', 'economy');

        // --- POUR TEST : on met des vols fictifs si FlightSimulation ne renvoie rien ---
        $flights = $flightSimulation->search($travelClass);
        if (empty($flights['outbounds'])) {
            $flights = [
                'outbounds' => [
                    [
                        'airline' => 'AirTest',
                        'flightNumber' => 'AT123',
                        'departureTime' => '10:00',
                        'arrivalTime' => '12:00',
                        'price' => '150€'
                    ]
                ],
                'inbounds' => [
                    [
                        'airline' => 'AirTest',
                        'flightNumber' => 'AT124',
                        'returnTime' => '16:00',
                        'arrivalReturnTime' => '18:00',
                        'price' => '150€'
                    ]
                ]
            ];
        }

        // Prépare les données pour Twig
        $searchData = [
            'tripType' => $tripType,
            'departure' => $departure,
            'arrival' => $arrival,
            'departureDate' => new \DateTime($departureDate),
            'returnDate' => $tripType === 'roundtrip' ? new \DateTime($returnDate) : null,
            'travelClass' => $travelClass,
        ];

        return $this->render('booking/booking_results.html.twig', [
            'search' => $searchData,
            'outbounds' => $flights['outbounds'],
            'inbounds' => $tripType === 'roundtrip' ? $flights['inbounds'] : [],
            'upcomingBookings' => [],
        ]);
    }

    // Si accès direct via GET, on renvoie au formulaire
    return $this->redirectToRoute('new_booking_request');
}

}
