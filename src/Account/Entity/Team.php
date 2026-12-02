<?php

namespace App\Account\Entity;

use App\Account\Repository\TeamRepository;
use Doctrine\ORM\Mapping as ORM;

/** A team of a company, with its own yearly travel budget. */
#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[ORM\Table(name: 'team')]
class Team
{
    public const NAME_MAX_LENGTH = 100;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: self::NAME_MAX_LENGTH)]
    private string $name = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Company $company = null;

    #[ORM\Column(type: 'float')]
    private float $annualBudget = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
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

    public function getAnnualBudget(): float
    {
        return $this->annualBudget;
    }

    public function setAnnualBudget(float $annualBudget): static
    {
        $this->annualBudget = max($annualBudget, 0);

        return $this;
    }
}
