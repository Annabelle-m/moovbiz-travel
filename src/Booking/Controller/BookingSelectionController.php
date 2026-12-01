<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Exception\IncompleteBookingDataException;
use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\BookingCreationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;

#[Route(path: '/booking')]
#[IsGranted(attribute: Role::CONSULTANT)]
class BookingSelectionController extends AbstractController
{
    #[Route(path: '/selection', name: Routes::BOOKING_SELECTION, methods: ['POST'])]
    public function selection(Request $request, BookingCreationService $creation, LayoutResolver $layoutResolver): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        try {
            $booking = $creation->createFromSelection($user, $request->request->all(), $this->isGranted(Role::ADMIN));
        } catch (IncompleteBookingDataException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute($layoutResolver->dashboardRoute());
        } catch (InvalidBookingRequestException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::NEW_BOOKING_REQUEST);
        }

        return $this->redirectToRoute(Routes::BOOKING_CONFIRMATION, ['id' => $booking->getId()]);
    }
}
