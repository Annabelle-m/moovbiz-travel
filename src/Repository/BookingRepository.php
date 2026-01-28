<?php

namespace App\Repository;

use App\Entity\Booking;
use App\Entity\Company;
use App\Enum\Status;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * Toutes les réservations d’une entreprise
     */
    public function findByCompany(Company $company): array
    {
        return $this->createQueryBuilder('booking')
            ->join('booking.user', 'user')
            ->where('user.company = :company')
            ->setParameter('company', $company)
            ->orderBy('booking.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Réservations d’une entreprise filtrées par statut
     */
    public function findByCompanyAndStatus(
        Company $company,
        Status $status
    ): array {
        return $this->createQueryBuilder('booking')
            ->join('booking.user', 'user')
            ->where('user.company = :company')
            ->andWhere('booking.status = :status')
            ->setParameter('company', $company)
            ->setParameter('status', $status)
            ->orderBy('booking.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Réservations d’une entreprise dont l’admin connecté est le référent
     */
    public function findByCompanyAndReferent(
        Company $company,
        int $referentAdminId
    ): array {
        return $this->createQueryBuilder('booking')
            ->join('booking.user', 'user')
            ->where('user.company = :company')
            ->andWhere('user.referentAdmin = :referentAdmin')
            ->setParameter('company', $company)
            ->setParameter('referentAdmin', $referentAdminId)
            ->orderBy('booking.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
