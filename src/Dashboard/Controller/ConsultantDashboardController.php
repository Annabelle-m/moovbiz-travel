<?php

namespace App\Dashboard\Controller;

use App\Account\Entity\User;
use App\Dashboard\Service\DashboardService;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(attribute: Role::CONSULTANT)]
final class ConsultantDashboardController extends AbstractController
{
    #[Route('/consultant/dashboard', name: Routes::CONSULTANT_DASHBOARD)]
    public function dashboard(DashboardService $dashboard): Response
    {
        /** @var User $consultant */
        $consultant = $this->getUser();

        return $this->render(
            'dashboard/consultant/index.html.twig',
            $dashboard->consultantOverview($consultant, new \DateTimeImmutable())
        );
    }
}
