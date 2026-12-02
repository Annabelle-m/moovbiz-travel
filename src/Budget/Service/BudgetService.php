<?php

namespace App\Budget\Service;

use App\Account\Entity\Company;
use App\Budget\Repository\BudgetRepository;

/** Yearly budget figures of a company and the update of its total. */
final class BudgetService
{
    public function __construct(
        private readonly BudgetRepository $budgets,
        private readonly TeamBudgetService $teamBudgets,
    ) {
    }

    /**
     * @return array{year: int, budgetTotal: float, approvedAmount: float, pendingAmount: float, remainingAmount: float, byUser: array, teams: array}
     */
    public function overview(Company $company, int $year): array
    {
        $total = $this->budgets->getOrCreateYearBudget($company, $year)->getAmountTotal();
        $approved = $this->budgets->getApprovedAmountByCompany($company, $year);

        return [
            'year' => $year,
            'budgetTotal' => $total,
            'approvedAmount' => $approved,
            'pendingAmount' => $this->budgets->getPendingAmountByCompany($company, $year),
            'remainingAmount' => max($total - $approved, 0),
            'byUser' => $this->budgets->getApprovedAmountByUser($company, $year),
            'teams' => $this->teamBudgets->overview($company, $year),
        ];
    }

    public function updateTotal(Company $company, int $year, float $amount): void
    {
        $budget = $this->budgets->getOrCreateYearBudget($company, $year);
        $budget->setAmountTotal(max($amount, 0));
        $this->budgets->save($budget);
    }
}
