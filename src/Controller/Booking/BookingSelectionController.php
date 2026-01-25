<?php

namespace App\Controller\Booking;

use App\Entity\Booking;
use App\Enum\Status;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/booking')]
#[IsGranted('ROLE_CONSULTANT')]
class BookingSelectionController extends AbstractController
{
    #[Route('/selection', name: 'booking_selection', methods: ['GET'])]
    public function bookingSelection(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        /* =============================
       RÉCUPÉRATION DES DONNÉES (GET)
    ============================== */
        $origin        = $request->query->get('origin');
        $destination   = $request->query->get('destination');
        $departureDate = $request->query->get('departureDate');
        $returnDate    = $request->query->get('returnDate'); // optionnel
        $airline       = $request->query->get('airline');
        $flightNumber  = $request->query->get('flightNumber');
        $travelClass   = $request->query->get('travelClass');
        $amount        = $request->query->get('amount');

        /* =============================
       VALIDATION MINIMALE
    ============================== */
        if (
            empty($origin) ||
            empty($destination) ||
            empty($departureDate) ||
            empty($airline) ||
            empty($flightNumber) ||
            empty($travelClass) ||
            empty($amount)
        ) {
            throw new \RuntimeException('Données de réservation incomplètes');
        }

        /* =============================
       GESTION DES DATES
    ============================== */
        try {
            $departure = new \DateTimeImmutable($departureDate);
            $return = !empty($returnDate)
                ? new \DateTimeImmutable($returnDate)
                : null;
        } catch (\Exception $e) {
            throw new \RuntimeException('Format de date invalide');
        }

        if ($return && $return < $departure) {
            throw new \RuntimeException(
                'La date de retour doit être postérieure à la date de départ'
            );
        }

        /* =============================
       CRÉATION DE LA RÉSERVATION
    ============================== */
        $booking = new Booking();
        $booking->setUser($user);
        $booking->setOrigin((string) $origin);
        $booking->setDestination((string) $destination);
        $booking->setDepartureDate($departure);
        $booking->setReturnDate($return);
        $booking->setAirline((string) $airline);
        $booking->setFlightNumber((string) $flightNumber);
        $booking->setTravelClass((string) $travelClass);
        $booking->setAmount((string) $amount);

        // Statut métier
        $booking->setStatus(Status::PENDING);

        $booking->setCreatedAt(new \DateTimeImmutable());
        $booking->setUpdatedAt(new \DateTimeImmutable());

        $em->persist($booking);
        $em->flush();

        $this->addFlash('success', 'Réservation enregistrée avec succès');

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }
}
