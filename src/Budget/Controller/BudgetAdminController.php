<?php

namespace App\Budget\Controller;

use App\Account\Entity\User;
use App\Budget\Repository\BudgetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

final class BudgetAdminController extends AbstractController
{
    #[Route('/admin/budget', name: Routes::ADMIN_BUDGET)]
    public function index(
        Request $request,
        BudgetRepository $budgetRepository
    ): Response {
        $this->denyAccessUnlessGranted(Role::ADMIN);

        /** @var User $user */
        $user = $this->getUser();
        $company = $user->getCompany();

        // ===== YEAR =====
        $year = (int) ($request->query->get('year') ?? date('Y'));

        // ===== BUDGET ANNUEL (month = 0) =====
        $yearBudget = $budgetRepository->getOrCreateYearBudget($company, $year);

        // ===== UPDATE BUDGET TOTAL =====
        if ($request->isMethod('POST')) {
            $amount = (float) $request->request->get('amountTotal', 0);
            $yearBudget->setAmountTotal($amount);
            $budgetRepository->getEntityManager()->flush();

            return $this->redirectToRoute(Routes::ADMIN_BUDGET, ['year' => $year]);
        }

        // ===== CALCULS =====
        $budgetTotal    = $yearBudget->getAmountTotal();
        $approvedAmount = $budgetRepository->getApprovedAmountByCompany($company, $year);
        $pendingAmount  = $budgetRepository->getPendingAmountByCompany($company, $year);
        $remaining      = max($budgetTotal - $approvedAmount, 0);

        // ===== PAR COLLABORATEUR =====
        $byUser = $budgetRepository->getApprovedAmountByUser($company, $year);

        // ===== RENDER =====
        return $this->render('budget/budget_index.html.twig', [
            'year'            => $year,
            'budgetTotal'     => $budgetTotal,
            'approvedAmount'  => $approvedAmount,
            'pendingAmount'   => $pendingAmount,
            'remainingAmount' => $remaining,
            'byUser'          => $byUser,
        ]);
    }
}
