<?php

namespace App\Booking\Controller;

use App\Booking\Repository\BookingRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/admin/bookings')]
#[IsGranted(attribute: 'ROLE_ADMIN')]
class BookingCompanyController extends AbstractController
{
    #[Route(path: '/company', name: 'admin_company_bookings', methods: ['GET'])]
    public function index(BookingRepository $bookingRepository): Response
    {
        /** @var \App\Entity\User $admin */
        $admin = $this->getUser();

        if (!$admin || !$admin->getCompany()) {
            throw $this->createAccessDeniedException();
        }

        $bookings = $bookingRepository->findByCompany(
            $admin->getCompany()
        );

        return $this->render(view: 'booking/booking_company.html.twig', parameters: [
            'layout'   => 'dashboard/admin/dashboard_layout.html.twig',
            'bookings' => $bookings,
        ]);
    }
}
