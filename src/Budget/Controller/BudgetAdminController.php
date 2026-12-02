<?php

namespace App\Budget\Controller;

use App\Account\Entity\User;
use App\Budget\Service\BudgetService;
use App\Budget\Service\TeamBudgetService;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(attribute: Role::ADMIN)]
final class BudgetAdminController extends AbstractController
{
    private const FIELD_AMOUNT = 'amountTotal';
    private const QUERY_YEAR = 'year';

    #[Route('/admin/budget', name: Routes::ADMIN_BUDGET)]
    public function index(Request $request, BudgetService $budgetService): Response
    {
        /** @var User $admin */
        $admin = $this->getUser();
        $company = $admin->getCompany();
        $year = $request->query->getInt(self::QUERY_YEAR, (int) date('Y'));

        if ($request->isMethod('POST')) {
            $budgetService->updateTotal($company, $year, (float) $request->request->get(self::FIELD_AMOUNT, 0));

            return $this->redirectToRoute(Routes::ADMIN_BUDGET, [self::QUERY_YEAR => $year]);
        }

        return $this->render('budget/budget_index.html.twig', $budgetService->overview($company, $year));
    }

    #[Route('/admin/budget/team', name: Routes::ADMIN_BUDGET_TEAM, methods: ['POST'])]
    public function saveTeam(Request $request, TeamBudgetService $teamBudgets): Response
    {
        /** @var User $admin */
        $admin = $this->getUser();
        $year = $request->query->getInt(self::QUERY_YEAR, (int) date('Y'));

        try {
            $teamBudgets->save(
                $admin->getCompany(),
                $request->request->getInt('teamId') ?: null,
                (string) $request->request->get('name', ''),
                (float) $request->request->get(self::FIELD_AMOUNT, 0)
            );
            $this->addFlash(FlashType::SUCCESS, 'Budget de l’équipe enregistré.');
        } catch (\InvalidArgumentException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());
        }

        return $this->redirectToRoute(Routes::ADMIN_BUDGET, [self::QUERY_YEAR => $year]);
    }
}
