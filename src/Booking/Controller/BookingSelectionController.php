<?php

namespace App\Booking\Controller;

use App\Booking\Entity\Booking;
use App\Booking\Enum\Status;
use App\Booking\Service\BookingApprovalPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingSelectionController extends AbstractController
{
    #[Route(path: '/selection', name: Routes::BOOKING_SELECTION, methods: ['POST'])]
    public function selection(Request $request, EntityManagerInterface $em, BookingApprovalPolicy $approvalPolicy): Response
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        $isAdmin = $this->isGranted(attribute: Role::ADMIN);

        /* =============================
           DONNÉES FORMULAIRE (RECHERCHE)
        ============================== */
        $departureCity = $request->request->get(key: 'departureCity');
        $arrivalCity = $request->request->get(key: 'arrivalCity');
        $departureDate = $request->request->get(key: 'departureDate');
        $returnDate = $request->request->get(key: 'returnDate');
        $travelClass = $request->request->get(key: 'travelClass');
        $amount = $request->request->get(key: 'amount', default: '0');

        /* =============================
           DONNÉES VOL (SIMULATION)
        ============================== */
        $outboundAirline = $request->request->get(key: 'outboundAirline');
        $outboundFlightNumber = $request->request->get(key: 'outboundFlightNumber');
        $departureTime = trim(string: (string) $request->request->get(key: 'departureTime'));
        $arrivalTime = trim(string: (string) $request->request->get(key: 'arrivalTime'));

        $inboundAirline = $request->request->get(key: 'inboundAirline');
        $inboundFlightNumber = $request->request->get(key: 'inboundFlightNumber');
        $returnTime = $request->request->get(key: 'returnTime')
            ? trim(string: $request->request->get(key: 'returnTime'))
            : null;
        $arrivalReturnTime = $request->request->get(key: 'arrivalReturnTime')
            ? trim(string: $request->request->get(key: 'arrivalReturnTime'))
            : null;

        /* =============================
           VALIDATIONS MINIMALES
        ============================== */
        if (!$departureCity || !$arrivalCity || !$departureDate || !$travelClass) {
            $this->addFlash(type: FlashType::ERROR, message: 'Données de réservation incomplètes.');
            return $this->redirectToRoute(
                route: $isAdmin ? Routes::ADMIN_DASHBOARD : Routes::CONSULTANT_DASHBOARD
            );
        }

        if (
            !$outboundAirline ||
            !$outboundFlightNumber ||
            !$departureTime ||
            !$arrivalTime
        ) {
            $this->addFlash(type: FlashType::ERROR, message: 'Veuillez sélectionner un vol aller.');
            return $this->redirectToRoute(route: Routes::NEW_BOOKING_REQUEST);
        }

        if (!$isAdmin && $approvalPolicy->exceedsCap($user, (float) $amount)) {
            $this->addFlash(type: FlashType::ERROR, message: sprintf(
                'Ce voyage dépasse votre plafond par voyage (%d €).',
                $user->getTripCap()
            ));
            return $this->redirectToRoute(route: Routes::NEW_BOOKING_REQUEST);
        }

        /* =============================
           CRÉATION BOOKING
        ============================== */
        $booking = new Booking();
        $booking->setUser($user);

        // ===== ALLER =====
        $booking->setDepartureCity(departureCity: $departureCity);
        $booking->setArrivalCity(arrivalCity: $arrivalCity);
        $booking->setDepartureDate(departureDate: new \DateTimeImmutable(datetime: $departureDate));
        $booking->setArrivalDate(arrivalDate: new \DateTimeImmutable(datetime: $departureDate));
        $booking->setDepartureTime(departureTime: $departureTime);
        $booking->setArrivalTime(arrivalTime: $arrivalTime);
        $booking->setOutboundAirline(outboundAirline: $outboundAirline);
        $booking->setOutboundFlightNumber(outboundFlightNumber: $outboundFlightNumber);

        // ===== RETOUR (OPTIONNEL) =====
        if ($returnDate && $inboundAirline && $inboundFlightNumber) {
            $booking->setReturnCity(returnCity: $arrivalCity);
            $booking->setArrivalReturnCity(arrivalReturnCity: $departureCity);
            $booking->setReturnDate(returnDate: new \DateTimeImmutable($returnDate));
            $booking->setArrivalReturnDate(arrivalReturnDate: new \DateTimeImmutable($returnDate));
            $booking->setReturnTime(returnTime: $returnTime);
            $booking->setArrivalReturnTime(arrivalReturnTime: $arrivalReturnTime);
            $booking->setInboundAirline(inboundAirline: $inboundAirline);
            $booking->setInboundFlightNumber(inboundFlightNumber: $inboundFlightNumber);
        }


        // ===== AUTRES INFOS =====
        $booking->setTravelClass(travelClass: $travelClass);
        $booking->setAmount(amount: (float) $amount);
        $booking->setStatus(
            status: $approvalPolicy->statusFor($user, $isAdmin, (float) $amount)
        );
        $booking->setCreatedAt(createdAt: new \DateTimeImmutable());
        $booking->setUpdatedAt(updatedAt: new \DateTimeImmutable());

        /* =============================
           PERSISTENCE
        ============================== */
        $em->persist(object: $booking);
        $em->flush();

        return $this->redirectToRoute(route: Routes::BOOKING_CONFIRMATION, parameters: [
            'id' => $booking->getId(),
        ]);
    }
}
