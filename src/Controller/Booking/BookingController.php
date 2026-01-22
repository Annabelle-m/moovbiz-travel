<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Entity\Travel;
use App\Enum\Status;
use App\Service\FlightSimulation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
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
            $returnDate = $request->request->get('date_return', '');
            $travelClass = $request->request->get('travel_class', 'economy');

            // Simulation des vols
            $flights = $flightSimulation->search($travelClass);
            if (empty($flights['outbounds'])) {
                $flights = [
                    'outbounds' => [
                        [
                            'airline' => 'AirTest',
                            'flightNumber' => 'AT123',
                            'departureTime' => '10:00',
                            'arrivalTime' => '12:00',
                            'price' => '150€',
                            'seatsAvailable' => 5
                        ]
                    ],
                    'inbounds' => [
                        [
                            'airline' => 'AirTest',
                            'flightNumber' => 'AT124',
                            'returnTime' => '16:00',
                            'arrivalReturnTime' => '18:00',
                            'price' => '150€',
                            'seatsAvailable' => 5
                        ]
                    ]
                ];
            }

            $searchData = [
                'tripType' => $tripType,
                'departure' => $departure,
                'arrival' => $arrival,
                'departureDate' => new \DateTime($departureDate),
                'returnDate' => $tripType === 'roundtrip' && $returnDate ? new \DateTime($returnDate) : null,
                'travelClass' => $travelClass,
            ];

            return $this->render('booking/booking_results.html.twig', [
                'search' => $searchData,
                'outbounds' => $flights['outbounds'],
                'inbounds' => $tripType === 'roundtrip' ? $flights['inbounds'] : [],
                'upcomingBookings' => [],
            ]);
        }

        return $this->redirectToRoute('new_booking_request');
    }

    #[Route('/confirm', name: 'booking_confirm', methods: ['POST'])]
    public function confirmBooking(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        // === DONNÉES OBLIGATOIRES ===
        $origin = $request->request->get('origin');
        $destination = $request->request->get('destination');
        $departureDate = $request->request->get('departureDate');
        $returnDate = $request->request->get('returnDate');
        $airline = $request->request->get('airline');
        $flightNumber = $request->request->get('flightNumber');
        $travelClass = $request->request->get('travelClass');
        $amount = $request->request->get('amount');

        // Vérification strict
        if (!$origin || !$destination || !$departureDate || !$airline || !$flightNumber || !$travelClass || !$amount) {
            throw new \RuntimeException('Données de réservation incomplètes');
        }

        // ======================
        // ===== TRAVEL =====
        // ======================
        $travel = new Travel();
        $travel->setUser($user);
        $travel->setOrigin((string)$origin);
        $travel->setDestination((string)$destination);
        $travel->setDateDeparture(new \DateTime($departureDate));

        if (!empty($returnDate)) {
            $travel->setDateReturn(new \DateTime($returnDate));
        }

        $travel->setAirline((string)$airline);
        $travel->setFlightNumber((string)$flightNumber);
        $travel->setTravelClass((string)$travelClass);
        $travel->setAmount((string)$amount);
        $travel->setCreatedAt(new \DateTimeImmutable());
        $travel->setUpdatedAt(new \DateTimeImmutable());

        // ===== STATUS SELON ROLE =====
        if ($this->isGranted('ROLE_CONSULTANT')) {
            $travel->setStatus(Status::PENDING);
        } else {
            $travel->setStatus(Status::APPROVED);
        }

        $em->persist($travel);

        // ======================
        // ===== BOOKING =====
        // ======================
        $booking = new Booking();
        $booking->setUser($user);
        $booking->setTravel($travel);
        $booking->setDepartureDate(new \DateTimeImmutable($departureDate));

        if (!empty($returnDate)) {
            $booking->setReturnDate(new \DateTimeImmutable($returnDate));
        }

        $booking->setAirline((string)$airline);
        $booking->setFlightNumber((string)$flightNumber);
        $booking->setTravelClass((string)$travelClass);
        $booking->setAmount((string)$amount);
        $booking->setStatus($travel->getStatus());
        $booking->setCreatedAt(new \DateTimeImmutable());
        $booking->setUpdatedAt(new \DateTimeImmutable());

        // Décrémentation des places
        if ($travel->getSeatsAvailable() > 0) {
            $travel->decrementSeats(1);
        }

        $em->persist($booking);
        $em->flush();

        $this->addFlash('success', 'Réservation enregistrée avec succès');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }

        #[Route('/booking/{id}/confirmation', name: 'booking_confirmation')]
    public function bookingConfirmation(
        Booking $booking,
        EntityManagerInterface $em,
        MailerInterface $mailer
    ): Response {
        // ===== Sécurité : la réservation doit appartenir à l'utilisateur connecté =====
        if ($booking->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // ===== Gestion du statut selon le rôle =====
        if ($this->isGranted('ROLE_ADMIN')) {
            $booking->setStatus(Status::APPROVED);
        } else {
            $booking->setStatus(Status::PENDING);
        }

        $em->persist($booking);
        $em->flush();

        // ===== Envoi d'email selon le statut =====
        if ($booking->getStatus() === Status::APPROVED) {
            // Email au client
            $email = (new Email())
                ->from('noreply@mbt.fr')
                ->to($booking->getUser()->getEmail())
                ->subject('Confirmation de votre réservation')
                ->html($this->renderView('emails/booking_confirmation.html.twig', [
                    'booking' => $booking
                ]));

            $mailer->send($email);
        } elseif ($booking->getStatus() === Status::PENDING) {
            // Email à l'admin référent du profil
            $adminReferent = $booking->getUser()->getReferentAdmin();

            if ($adminReferent) {
                $email = (new Email())
                    ->from('noreply@mbt.fr')
                    ->to($adminReferent->getEmail())
                    ->subject('Nouvelle réservation à valider')
                    ->html($this->renderView('emails/booking_pending_admin.html.twig', [
                        'booking' => $booking
                    ]));

                $mailer->send($email);
            }
        }

        // ===== Affichage confirmation réservation =====
        return $this->render('booking/booking_confirmation.html.twig', [
            'booking' => $booking,
        ]);
    }
}
