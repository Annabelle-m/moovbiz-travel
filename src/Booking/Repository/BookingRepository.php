<?php

namespace App\Booking\Repository;

use App\Booking\Entity\Booking;
use App\Account\Entity\Company;
use App\Account\Entity\User;
use App\Booking\Enum\Status;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Shared\Constant\Limit;

class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /* ===================================================== */
    /* ===================== LISTING ======================= */
    /* ===================================================== */

    public function findByCompany(Company $company): array
    {
        return $this->createQueryBuilder('b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->setParameter('company', $company)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByCompanyAndStatus(
        Company $company,
        Status $status
    ): array {
        return $this->createQueryBuilder('b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.status = :status')
            ->setParameter('company', $company)
            ->setParameter('status', $status)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByCompanyAndReferent(
        Company $company,
        int $referentAdminId
    ): array {
        return $this->createQueryBuilder('b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('u.referentAdmin = :referentAdmin')
            ->setParameter('company', $company)
            ->setParameter('referentAdmin', $referentAdminId)
            ->orderBy('b.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /* ===================================================== */
    /* ===================== STATS ========================= */
    /* ===================================================== */

    public function countByCompany(Company $company): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->setParameter('company', $company)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getTotalAmountByCompany(Company $company): float
    {
        return (float) $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->setParameter('company', $company)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * ✅ NOMBRE TOTAL DE RÉSERVATIONS SUR UNE ANNÉE
     */
    public function countByCompanyAndYear(
        Company $company,
        int $year
    ): int {
        $start = new \DateTimeImmutable("$year-01-01 00:00:00");
        $end = new \DateTimeImmutable("$year-12-31 23:59:59");

        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->setParameter('company', $company)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * ✅ MONTANT TOTAL SUR UNE ANNÉE
     */
    public function getTotalAmountByCompanyAndYear(
        Company $company,
        int $year
    ): float {
        $start = new \DateTimeImmutable("$year-01-01 00:00:00");
        $end = new \DateTimeImmutable("$year-12-31 23:59:59");

        return (float) $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->setParameter('company', $company)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findUpcomingByCompany(Company $company): array
    {
        return $this->createQueryBuilder('b')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.departureDate >= :today')
            ->setParameter('company', $company)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('b.departureDate', 'ASC')
            ->setMaxResults(Limit::TOP_DESTINATIONS)
            ->getQuery()
            ->getResult();
    }

    public function getApprovedAmountByCompanyAndYear(
        Company $company,
        int $year
    ): float {
        $start = new \DateTimeImmutable("$year-01-01 00:00:00");
        $end = new \DateTimeImmutable("$year-12-31 23:59:59");

        return (float) $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->join('b.user', 'u')
            ->where('u.company = :company')
            ->andWhere('b.status = :status')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->setParameter('company', $company)
            ->setParameter('status', Status::APPROVED)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /* ===================================================== */
    /* ================= BOOKINGS OF ONE USER ============== */
    /* ===================================================== */

    /** Bookings that have not departed yet (soonest first), passed ones excluded. */
    public function findUpcomingByUser(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.departureDate >= :today')
            ->setParameter('user', $user)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('b.departureDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** Bookings flagged as passed (most recent first). */
    public function findPastByUser(User $user): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.departureDate < :today')
            ->setParameter('user', $user)
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('b.departureDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findCancelledByUser(User $user): array
    {
        return $this->findBy(
            ['user' => $user, 'status' => Status::CANCELLED],
            ['departureDate' => 'DESC']
        );
    }

    /** Every booking of the user, ordered by departure date. */
    public function findAllByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['departureDate' => 'ASC']);
    }

    /** Amount already committed by the user this year: everything but rejected and cancelled bookings. */
    public function getCommittedAmountByUserAndYear(User $user, int $year): float
    {
        return (float) $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.amount), 0)')
            ->where('b.user = :user')
            ->andWhere('b.status NOT IN (:released)')
            ->andWhere('b.createdAt BETWEEN :start AND :end')
            ->setParameter('user', $user)
            ->setParameter('released', [Status::REJECTED, Status::CANCELLED])
            ->setParameter('start', new \DateTimeImmutable("$year-01-01 00:00:00"))
            ->setParameter('end', new \DateTimeImmutable("$year-12-31 23:59:59"))
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function save(Booking $booking): void
    {
        $this->getEntityManager()->persist($booking);
        $this->getEntityManager()->flush();
    }
}
