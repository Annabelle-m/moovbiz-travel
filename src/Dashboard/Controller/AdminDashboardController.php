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

#[IsGranted(attribute: Role::ADMIN)]
class AdminDashboardController extends AbstractController
{
    #[Route('/admin/dashboard', name: Routes::ADMIN_DASHBOARD)]
    public function index(DashboardService $dashboard): Response
    {
        /** @var User $admin */
        $admin = $this->getUser();

        return $this->render(
            'dashboard/admin/index.html.twig',
            $dashboard->adminOverview($admin, (int) date('Y'))
        );
    }
}
