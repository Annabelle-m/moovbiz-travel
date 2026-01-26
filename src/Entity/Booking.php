<?php

namespace App\Entity;

use App\Enum\Status;
use App\Repository\BookingRepository;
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

  #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
private ?\DateTimeImmutable $departureTime = null;


    #[ORM\Column(length: 100)]
    private ?string $arrivalCity = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $arrivalDate = null;

#[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
private ?\DateTimeImmutable $arrivalTime = null;

    #[ORM\Column(length: 50)]
    private ?string $outboundAirline = null;

    #[ORM\Column(length: 50)]
    private ?string $outboundFlightNumber = null;

#[ORM\Column(length: 100, nullable: true)]
private ?string $returnCity = null;

#[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
private ?\DateTimeImmutable $returnDate = null;


   #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
private ?\DateTimeImmutable $returnTime = null;

#[ORM\Column(length: 100, nullable: true)]
private ?string $arrivalReturnCity = null;

#[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
private ?\DateTimeImmutable $arrivalReturnDate = null;


  #[ORM\Column(type: Types::TIME_IMMUTABLE, nullable: true)]
private ?\DateTimeImmutable $arrivalReturnTime = null;


    #[ORM\Column(length: 50)]
    private ?string $inboundAirline = null;

    #[ORM\Column(length: 50)]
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

    public function getDepartureTime(): ?\DateTimeImmutable
    {
        return $this->departureTime;
    }

    public function setDepartureTime(?\DateTimeImmutable $departureTime): self
    {
        $this->departureTime = $departureTime;
        return $this;
    }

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

    public function getArrivalTime(): ?\DateTimeImmutable
    {
        return $this->arrivalTime;
    }

    public function setArrivalTime(?\DateTimeImmutable $arrivalTime): self
    {
        $this->arrivalTime = $arrivalTime;
        return $this;
    }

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

    public function getReturnTime(): ?\DateTimeImmutable
    {
        return $this->returnTime;
    }

    public function setReturnTime(?\DateTimeImmutable $returnTime): self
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

    public function getArrivalReturnTime(): ?\DateTimeImmutable
    {
        return $this->arrivalReturnTime;
    }

    public function setArrivalReturnTime(?\DateTimeImmutable $arrivalReturnTime): self
    {
        $this->arrivalReturnTime = $arrivalReturnTime;
        return $this;
    }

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
