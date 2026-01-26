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
    #[Route('/selection', name: 'booking_selection', methods: ['GET','POST'])]
    public function selection(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        /* =============================
           DONNÉES FORMULAIRE
        ============================== */
        $departureCity      = $request->request->get('departureCity');
        $arrivalCity        = $request->request->get('arrivalCity');
        $departureDateInput = $request->request->get('departureDate');
        $returnDateInput    = $request->request->get('returnDate');
        $travelClass        = $request->request->get('travelClass');

        /* =============================
           DONNÉES VOL (FlightSimulation)
        ============================== */
        $outboundAirline      = $request->request->get('outboundAirline');
        $outboundFlightNumber = $request->request->get('outboundFlightNumber');
        $departureTimeInput   = $request->request->get('departureTime');
        $arrivalTimeInput     = $request->request->get('arrivalTime');

        $inboundAirline       = $request->request->get('inboundAirline');
        $inboundFlightNumber  = $request->request->get('inboundFlightNumber');
        $returnTimeInput      = $request->request->get('returnTime');
        $arrivalReturnTimeInput = $request->request->get('arrivalReturnTime');

        $amount = $request->request->get('amount');

        /* =============================
           VALIDATION FORMULAIRE
        ============================== */
        if (
            !$departureCity ||
            !$arrivalCity ||
            !$departureDateInput ||
            !$travelClass
        ) {
           dd($request->request->all());

        }

        /* =============================
           VALIDATION MÉTIER : VOL ALLER
        ============================== */
        if (
            empty($outboundAirline) ||
            empty($outboundFlightNumber) ||
            empty($departureTimeInput) ||
            empty($arrivalTimeInput)
        ) {
            throw new \RuntimeException('Veuillez sélectionner un vol aller');
        }

        /* =============================
           DATES
        ============================== */
        $departureDate = new \DateTimeImmutable($departureDateInput);
        $arrivalDate   = new \DateTimeImmutable($departureDateInput);

        /* =============================
           CRÉATION BOOKING
        ============================== */
        $booking = new Booking();

        $booking->setUser($user);

        /* ===== ALLER ===== */
        $booking->setDepartureCity($departureCity);
        $booking->setArrivalCity($arrivalCity);

        $booking->setDepartureDate($departureDate);
        $booking->setArrivalDate($arrivalDate);

        $booking->setDepartureTime(new \DateTimeImmutable($departureTimeInput));
        $booking->setArrivalTime(new \DateTimeImmutable($arrivalTimeInput));

        $booking->setOutboundAirline($outboundAirline);
        $booking->setOutboundFlightNumber($outboundFlightNumber);

        /* ===== RETOUR (OPTIONNEL) ===== */
        if ($returnDateInput) {

            $returnDate = new \DateTimeImmutable($returnDateInput);

            // règle métier : arrivalCity = returnCity
            $booking->setReturnCity($arrivalCity);
            $booking->setArrivalReturnCity($departureCity);

            $booking->setReturnDate($returnDate);
            $booking->setArrivalReturnDate($returnDate);

            if ($returnTimeInput) {
                $booking->setReturnTime(new \DateTimeImmutable($returnTimeInput));
            }

            if ($arrivalReturnTimeInput) {
                $booking->setArrivalReturnTime(new \DateTimeImmutable($arrivalReturnTimeInput));
            }

            if ($inboundAirline) {
                $booking->setInboundAirline($inboundAirline);
            }

            if ($inboundFlightNumber) {
                $booking->setInboundFlightNumber($inboundFlightNumber);
            }
        }

        /* ===== AUTRES ===== */
        $booking->setTravelClass($travelClass);
        $booking->setAmount($amount ?? '0');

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
