<?php

namespace App\Entity;

use App\Repository\StatisticRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StatisticRepository::class)]
class Statistic
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $travelNumber = null;

    #[ORM\Column]
    private ?int $travelTotal = null;

    #[ORM\Column]
    private ?int $expenseNumber = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $totalExpense = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $periode = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTravelNumber(): ?int
    {
        return $this->travelNumber;
    }

    public function setTravelNumber(int $travelNumber): static
    {
        $this->travelNumber = $travelNumber;

        return $this;
    }

    public function getTravelTotal(): ?int
    {
        return $this->travelTotal;
    }

    public function setTravelTotal(int $travelTotal): static
    {
        $this->travelTotal = $travelTotal;

        return $this;
    }

    public function getExpenseNumber(): ?int
    {
        return $this->expenseNumber;
    }

    public function setExpenseNumber(int $expenseNumber): static
    {
        $this->expenseNumber = $expenseNumber;

        return $this;
    }

    public function getTotalExpense(): ?string
    {
        return $this->totalExpense;
    }

    public function setTotalExpense(string $totalExpense): static
    {
        $this->totalExpense = $totalExpense;

        return $this;
    }

    public function getPeriode(): ?\DateTime
    {
        return $this->periode;
    }

    public function setPeriode(?\DateTime $periode): static
    {
        $this->periode = $periode;

        return $this;
    }
}
