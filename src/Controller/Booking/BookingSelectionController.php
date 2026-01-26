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
    #[Route('/selection', name: 'booking_selection', methods: ['POST'])]
    public function selection(Request $request, EntityManagerInterface $em): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        /* =============================
           DONNÉES FORMULAIRE
        ============================== */
        $departureCity   = $request->request->get('departureCity');
        $arrivalCity     = $request->request->get('arrivalCity');
        $departureDate   = $request->request->get('departureDate');
        $returnDate      = $request->request->get('returnDate');
        $travelClass     = $request->request->get('travelClass');
        $amount          = $request->request->get('amount') ?? '0';

        /* =============================
           DONNÉES VOL (SIMULATION)
        ============================== */
        $outboundAirline      = $request->request->get('outboundAirline');
        $outboundFlightNumber = $request->request->get('outboundFlightNumber');
        $departureTime        = trim($request->request->get('departureTime'));
        $arrivalTime          = trim($request->request->get('arrivalTime'));

        $inboundAirline       = $request->request->get('inboundAirline');
        $inboundFlightNumber  = $request->request->get('inboundFlightNumber');
        $returnTime           = $request->request->get('returnTime')
            ? trim($request->request->get('returnTime'))
            : null;
        $arrivalReturnTime    = $request->request->get('arrivalReturnTime')
            ? trim($request->request->get('arrivalReturnTime'))
            : null;

        /* =============================
           VALIDATIONS MINIMALES
        ============================== */
        if (
            !$departureCity ||
            !$arrivalCity ||
            !$departureDate ||
            !$travelClass
        ) {
            throw new \RuntimeException('Données de réservation incomplètes');
        }

        if (
            !$outboundAirline ||
            !$outboundFlightNumber ||
            !$departureTime ||
            !$arrivalTime
        ) {
            throw new \RuntimeException('Veuillez sélectionner un vol aller');
        }

        /* =============================
           CRÉATION BOOKING
        ============================== */
        $booking = new Booking();
        $booking->setUser($user);

        // ===== ALLER =====
        $booking->setDepartureCity($departureCity);
        $booking->setArrivalCity($arrivalCity);
        $booking->setDepartureDate(new \DateTimeImmutable($departureDate));
        $booking->setArrivalDate(new \DateTimeImmutable($departureDate));
        $booking->setDepartureTime($departureTime);
        $booking->setArrivalTime($arrivalTime);
        $booking->setOutboundAirline($outboundAirline);
        $booking->setOutboundFlightNumber($outboundFlightNumber);

        // ===== RETOUR (OPTIONNEL) =====
        if ($returnDate) {
            $booking->setReturnCity($arrivalCity);
            $booking->setArrivalReturnCity($departureCity);
            $booking->setReturnDate(new \DateTimeImmutable($returnDate));
            $booking->setArrivalReturnDate(new \DateTimeImmutable($returnDate));
            $booking->setReturnTime($returnTime);
            $booking->setArrivalReturnTime($arrivalReturnTime);
            $booking->setInboundAirline($inboundAirline);
            $booking->setInboundFlightNumber($inboundFlightNumber);
        }

        // ===== AUTRES =====
        $booking->setTravelClass($travelClass);
        $booking->setAmount($amount);
        $booking->setStatus(
            $this->isGranted('ROLE_ADMIN')
                ? Status::APPROVED
                : Status::PENDING
        );
        $booking->setCreatedAt(new \DateTimeImmutable());
        $booking->setUpdatedAt(new \DateTimeImmutable());

        /* =============================
           PERSISTENCE
        ============================== */
        $em->persist($booking);
        $em->flush();

        return $this->redirectToRoute('booking_confirmation', [
            'id' => $booking->getId(),
        ]);
    }
}
