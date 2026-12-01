<?php

namespace App\Budget\Entity;

use App\Account\Entity\Company;
use App\Budget\Repository\BudgetRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BudgetRepository::class)]
#[ORM\Table(name: 'budget')]
class Budget
{
    /** Month value that marks the yearly budget row (0 = whole year). */
    public const ANNUAL_MONTH = 0;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'budgets')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Company $company = null;

    #[ORM\Column]
    private int $month;

    #[ORM\Column]
    private int $year;

    #[ORM\Column(type: 'float')]
    private float $amountTotal = 0;

    #[ORM\Column(type: 'float')]
    private float $bookingTotal = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCompany(): ?Company
    {
        return $this->company;
    }

    public function setCompany(Company $company): static
    {
        $this->company = $company;
        return $this;
    }

    public function getMonth(): int
    {
        return $this->month;
    }

    public function setMonth(int $month): static
    {
        $this->month = $month;
        return $this;
    }

    public function getYear(): int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;
        return $this;
    }

    public function getAmountTotal(): float
    {
        return $this->amountTotal;
    }

    public function setAmountTotal(float $amountTotal): static
    {
        $this->amountTotal = $amountTotal;
        return $this;
    }

    public function getBookingTotal(): float
    {
        return $this->bookingTotal;
    }

    public function setBookingTotal(float $bookingTotal): static
    {
        $this->bookingTotal = $bookingTotal;
        return $this;
    }
}
