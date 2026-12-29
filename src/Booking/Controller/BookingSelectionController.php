<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Enum\Status;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\BookingCreationService;
use App\Booking\Service\BookingNotifier;
use App\Travel\Service\TravelOfferStore;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingSelectionController extends AbstractController
{
    #[Route(path: '/selection', name: Routes::BOOKING_SELECTION, methods: ['POST'])]
    public function selection(Request $request, TravelOfferStore $store, BookingCreationService $creation, BookingNotifier $notifier): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $selection = $store->find((string) $request->request->get('offer'));
        if (!$selection) {
            $this->addFlash(FlashType::ERROR, 'Cette offre n’est plus disponible, veuillez refaire votre recherche.');

            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        try {
            $booking = $creation->create($user, ...$selection);
        } catch (InvalidBookingRequestException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST, ['type' => $selection[0]->type->value]);
        }

        $notifier->notify($booking);
        $this->addFlash(FlashType::SUCCESS, $booking->getStatus() === Status::APPROVED
            ? 'Réservation validée : il ne reste plus qu’à la payer.'
            : 'Votre demande est envoyée. Vous pourrez payer une fois qu’elle sera validée.');

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
    }
}
