<?php

namespace App\Budget\Service;

use App\Account\Entity\Company;
use App\Account\Entity\Team;
use App\Account\Repository\TeamRepository;
use App\Budget\Repository\BudgetRepository;

/** Yearly budget of each team of a company, compared with what its members spent. */
final class TeamBudgetService
{
    /** Share of the budget from which a team is reported as close to its limit. */
    private const WARNING_PERCENT = 90;
    private const PERCENT = 100;

    public const STATUS_OK = 'ok';
    public const STATUS_WARNING = 'warning';
    public const STATUS_EXCEEDED = 'exceeded';

    public function __construct(
        private readonly TeamRepository $teams,
        private readonly BudgetRepository $budgets,
    ) {
    }

    /**
     * @return list<array{team: Team, budget: float, spent: float, percent: int, status: string}>
     */
    public function overview(Company $company, int $year): array
    {
        $spentByTeam = $this->budgets->getApprovedAmountByTeam($company, $year);
        $rows = [];

        foreach ($this->teams->findByCompany($company) as $team) {
            $budget = $team->getAnnualBudget();
            $spent = $spentByTeam[$team->getId()] ?? 0.0;
            $percent = $budget > 0 ? (int) round($spent / $budget * self::PERCENT) : 0;

            $rows[] = [
                'team' => $team,
                'budget' => $budget,
                'spent' => $spent,
                'percent' => $percent,
                'status' => $this->status($budget, $spent, $percent),
            ];
        }

        return $rows;
    }

    public function save(Company $company, ?int $teamId, string $name, float $budget): void
    {
        $team = $teamId ? $this->teams->find($teamId) : new Team();

        // A team can only be edited by an admin of its own company.
        if ($team === null || ($team->getCompany() !== null && $team->getCompany() !== $company)) {
            throw new \InvalidArgumentException('Équipe introuvable.');
        }

        $name = trim($name);
        if ($name !== '') {
            $team->setName(mb_substr($name, 0, Team::NAME_MAX_LENGTH));
        }
        if ($team->getName() === '') {
            throw new \InvalidArgumentException('Le nom de l’équipe est obligatoire.');
        }

        $team->setCompany($company)->setAnnualBudget($budget);
        $this->teams->save($team);
    }

    private function status(float $budget, float $spent, int $percent): string
    {
        if ($budget > 0 && $spent > $budget) {
            return self::STATUS_EXCEEDED;
        }

        return $percent >= self::WARNING_PERCENT ? self::STATUS_WARNING : self::STATUS_OK;
    }
}
