<?php

namespace App\Booking\Entity;

use App\Account\Entity\User;
use App\Booking\Enum\Status;
use App\Booking\Repository\BookingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $departureCity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $departureDate = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $departureTime = null;


    #[ORM\Column(length: 100)]
    private ?string $arrivalCity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $arrivalDate = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $arrivalTime = null;

    #[ORM\Column(length: 50)]
    private ?string $outboundAirline = null;

    #[ORM\Column(length: 50)]
    private ?string $outboundFlightNumber = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $returnCity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $returnDate = null;


    #[ORM\Column(length: 50, nullable: true)]
    private ?string $returnTime = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $arrivalReturnCity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $arrivalReturnDate = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $arrivalReturnTime = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $inboundAirline = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $inboundFlightNumber = null;

    #[ORM\Column(length: 50)]
    private ?string $travelClass = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $amount = null;

    #[ORM\Column(enumType: Status::class)]
    private ?Status $status = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;



    // ===== RELATIONS =====
    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;


    // ===== GETTERS ET SETTERS =====
    // ==================== DEPART ====================
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDepartureCity(): ?string
    {
        return $this->departureCity;
    }

    public function setDepartureCity(?string $departureCity): self
    {
        $this->departureCity = $departureCity;
        return $this;
    }

    public function getDepartureDate(): ?\DateTimeImmutable
    {
        return $this->departureDate;
    }

    public function setDepartureDate(?\DateTimeImmutable $departureDate): self
    {
        $this->departureDate = $departureDate;
        return $this;
    }

    public function getDepartureTime(): ?string
    {
        return $this->departureTime;
    }

    public function setDepartureTime(?string $departureTime): self
    {
        $this->departureTime = $departureTime;
        return $this;
    }

    // ==================== ARRIVEE ====================

    public function getArrivalCity(): ?string
    {
        return $this->arrivalCity;
    }

    public function setArrivalCity(?string $arrivalCity): self
    {
        $this->arrivalCity = $arrivalCity;
        return $this;
    }

    public function getArrivalDate(): ?\DateTimeImmutable
    {
        return $this->arrivalDate;
    }

    public function setArrivalDate(?\DateTimeImmutable $arrivalDate): self
    {
        $this->arrivalDate = $arrivalDate;
        return $this;
    }

    public function getArrivalTime(): ?string
    {
        return $this->arrivalTime;
    }

    public function setArrivalTime(?string $arrivalTime): self
    {
        $this->arrivalTime = $arrivalTime;
        return $this;
    }

    // ==================== VOL ALLER ====================

    public function getOutboundAirline(): ?string
    {
        return $this->outboundAirline;
    }

    public function setOutboundAirline(?string $outboundAirline): self
    {
        $this->outboundAirline = $outboundAirline;
        return $this;
    }

    public function getOutboundFlightNumber(): ?string
    {
        return $this->outboundFlightNumber;
    }

    public function setOutboundFlightNumber(?string $outboundFlightNumber): self
    {
        $this->outboundFlightNumber = $outboundFlightNumber;
        return $this;
    }

    // ==================== RETOUR ====================

    public function getReturnCity(): ?string
    {
        return $this->returnCity;
    }

    public function setReturnCity(?string $returnCity): self
    {
        $this->returnCity = $returnCity;
        return $this;
    }

    public function getReturnDate(): ?\DateTimeImmutable
    {
        return $this->returnDate;
    }

    public function setReturnDate(?\DateTimeImmutable $returnDate): self
    {
        $this->returnDate = $returnDate;
        return $this;
    }

    public function getReturnTime(): ?string
    {
        return $this->returnTime;
    }

    public function setReturnTime(?string $returnTime): self
    {
        $this->returnTime = $returnTime;
        return $this;
    }

    public function getArrivalReturnCity(): ?string
    {
        return $this->arrivalReturnCity;
    }

    public function setArrivalReturnCity(?string $arrivalReturnCity): self
    {
        $this->arrivalReturnCity = $arrivalReturnCity;
        return $this;
    }

    public function getArrivalReturnDate(): ?\DateTimeImmutable
    {
        return $this->arrivalReturnDate;
    }

    public function setArrivalReturnDate(?\DateTimeImmutable $arrivalReturnDate): self
    {
        $this->arrivalReturnDate = $arrivalReturnDate;
        return $this;
    }

    public function getArrivalReturnTime(): ?string
    {
        return $this->arrivalReturnTime;
    }

    public function setArrivalReturnTime(?string $arrivalReturnTime): self
    {
        $this->arrivalReturnTime = $arrivalReturnTime;
        return $this;
    }

    // ==================== VOL RETOUR ====================

    public function getInboundAirline(): ?string
    {
        return $this->inboundAirline;
    }

    public function setInboundAirline(?string $inboundAirline): self
    {
        $this->inboundAirline = $inboundAirline;
        return $this;
    }

    public function getInboundFlightNumber(): ?string
    {
        return $this->inboundFlightNumber;
    }

    public function setInboundFlightNumber(?string $inboundFlightNumber): self
    {
        $this->inboundFlightNumber = $inboundFlightNumber;
        return $this;
    }

    // ==================== AUTRES ====================

    public function getTravelClass(): ?string
    {
        return $this->travelClass;
    }

    public function setTravelClass(?string $travelClass): self
    {
        $this->travelClass = $travelClass;
        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(?string $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }
}
