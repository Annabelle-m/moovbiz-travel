<?php

namespace App\Booking\Controller;

use App\Account\Entity\User;
use App\Booking\Service\BookingQueryService;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use App\Shared\Service\LayoutResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/admin/bookings')]
#[IsGranted(attribute: Role::ADMIN)]
class BookingCompanyController extends AbstractController
{
    #[Route(path: '/company', name: Routes::ADMIN_COMPANY_BOOKINGS, methods: ['GET'])]
    public function index(BookingQueryService $bookingQuery, LayoutResolver $layoutResolver): Response
    {
        /** @var User $admin */
        $admin = $this->getUser();
        if (!$admin->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('booking/booking_company.html.twig', $layoutResolver->viewContext() + [
            'bookings' => $bookingQuery->forCompany($admin->getCompany()),
        ]);
    }
}
