<?php

namespace App\Budget\Repository;

use App\Budget\Entity\Budget;
use App\Account\Entity\Company;
use App\Booking\Enum\Status;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class BudgetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Budget::class);
    }

    /* ===================================================== */
    /* ===================== DATES ========================= */
    /* ===================================================== */

    private function yearStart(int $year): \DateTimeImmutable
    {
        return new \DateTimeImmutable($year . '-01-01 00:00:00');
    }

    private function yearEnd(int $year): \DateTimeImmutable
    {
        return new \DateTimeImmutable($year . '-12-31 23:59:59');
    }

    /* ===================================================== */
    /* ================== BUDGET ANNUEL ==================== */
    /* ===================================================== */

    /**
     * 🎯 Budget annuel (month = 0)
     */
    public function getOrCreateYearBudget(
        Company $company,
        int $year
    ): Budget {
        $budget = $this->findOneBy([
            'company' => $company,
            'year'    => $year,
            'month'   => Budget::ANNUAL_MONTH,
        ]);

        if (!$budget) {
            $budget = new Budget();
            $budget
                ->setCompany($company)
                ->setYear($year)
                ->setMonth(Budget::ANNUAL_MONTH)
                ->setAmountTotal(0);

            $this->getEntityManager()->persist($budget);
            $this->getEntityManager()->flush();
        }

        return $budget;
    }

    /**
     * 💼 Montant total annuel alloué
     */
    public function getYearTotalAmount(
        Company $company,
        int $year
    ): float {
        return (float) $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amountTotal), 0)')
            ->where('b.company = :company')
            ->andWhere('b.year = :year')
            ->andWhere('b.month = ' . Budget::ANNUAL_MONTH)
            ->setParameter('company', $company)
            ->setParameter('year', $year)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /* ===================================================== */
    /* ============== BOOKINGS (CALCULÉS) ================== */
    /* ===================================================== */

    /**
     * 💰 Montant APPROVED (réservations confirmées)
     */
    public function getApprovedAmountByCompany(
        Company $company,
        int $year
    ): float {
        $qb = $this->getEntityManager()->createQueryBuilder();

        return (float) $qb
            ->select('COALESCE(SUM(b.amount), 0)')
            ->from('App\Booking\Entity\Booking', 'b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.status = :status')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->setParameter('company', $company)
            ->setParameter('status', Status::APPROVED)
            ->setParameter('start', $this->yearStart($year))
            ->setParameter('end', $this->yearEnd($year))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * ⏳ Montant PENDING (réservations en attente)
     */
    public function getPendingAmountByCompany(
        Company $company,
        int $year
    ): float {
        $qb = $this->getEntityManager()->createQueryBuilder();

        return (float) $qb
            ->select('COALESCE(SUM(b.amount), 0)')
            ->from('App\Booking\Entity\Booking', 'b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.status = :status')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->setParameter('company', $company)
            ->setParameter('status', Status::PENDING)
            ->setParameter('start', $this->yearStart($year))
            ->setParameter('end', $this->yearEnd($year))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * 👤 Dépenses par collaborateur (APPROVED)
     */
    public function getApprovedAmountByUser(
        Company $company,
        int $year
    ): array {
        $qb = $this->getEntityManager()->createQueryBuilder();

        return $qb
            ->select('u.id, u.firstName, u.lastName, COALESCE(SUM(b.amount), 0) AS total')
            ->from('App\Booking\Entity\Booking', 'b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.status = :status')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->groupBy('u.id')
            ->orderBy('total', 'DESC')
            ->setParameter('company', $company)
            ->setParameter('status', Status::APPROVED)
            ->setParameter('start', $this->yearStart($year))
            ->setParameter('end', $this->yearEnd($year))
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Approved spending of the year per team (members of the team only).
     *
     * @return array<int, float> team id => amount
     */
    public function getApprovedAmountByTeam(Company $company, int $year): array
    {
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('IDENTITY(u.team) AS teamId, COALESCE(SUM(b.amount), 0) AS total')
            ->from('App\Booking\Entity\Booking', 'b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('u.team IS NOT NULL')
            ->andWhere('b.status = :status')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->groupBy('u.team')
            ->setParameter('company', $company)
            ->setParameter('status', Status::APPROVED)
            ->setParameter('start', $this->yearStart($year))
            ->setParameter('end', $this->yearEnd($year))
            ->getQuery()
            ->getArrayResult();

        $byTeam = [];
        foreach ($rows as $row) {
            $byTeam[(int) $row['teamId']] = (float) $row['total'];
        }

        return $byTeam;
    }

    public function save(Budget $budget): void
    {
        $this->getEntityManager()->persist($budget);
        $this->getEntityManager()->flush();
    }
}
