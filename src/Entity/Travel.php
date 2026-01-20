<?php

namespace App\Entity;

use App\Enum\Status;
use App\Repository\TravelRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TravelRepository::class)]
class Travel
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private ?string $destination = null;

    #[ORM\Column(length: 100)]
    private ?string $origin = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $dateDeparture = null;

   #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
private ?\DateTime $dateReturn = null;

    #[ORM\Column(length: 100)]
    private ?string $airline = null;

    #[ORM\Column(length: 100)]
    private ?string $flightNumber = null;

    #[ORM\Column(length: 100)]
    private ?string $travelClass = null;

    #[ORM\Column(enumType: Status::class)]
    private ?Status $status = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $amount = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(type: Types::INTEGER)]
private ?int $seatsAvailable = 5;

    /**
     * @var Collection<int, Request>
     */
    #[ORM\OneToMany(targetEntity: TravelRequest::class, mappedBy: 'travel')]
    private Collection $requests;

    #[ORM\ManyToOne(inversedBy: 'travels')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    /**
     * @var Collection<int, Booking>
     */
    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'travel')]
    private Collection $bookings;

    public function __construct()
    {
        $this->requests = new ArrayCollection();
        $this->bookings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): ?string
    {
        return $this->destination;
    }

    public function setDestination(string $destination): static
    {
        $this->destination = $destination;

        return $this;
    }

    public function getOrigin(): ?string
    {
        return $this->origin;
    }


    public function setOrigin(string $origin): static
    {
        $this->origin = $origin;

        return $this;
    }

    public function getDateDeparture(): ?\DateTime
    {
        return $this->dateDeparture;
    }

    public function setDateDeparture(\DateTime $dateDeparture): static
    {
        $this->dateDeparture = $dateDeparture;

        return $this;
    }

    public function getDateReturn(): ?\DateTime
    {
        return $this->dateReturn;
    }

    public function setDateReturn(\DateTime $dateReturn): static
    {
        $this->dateReturn = $dateReturn;

        return $this;
    }

    public function setAirline(string $airline): static
    {
        $this->airline = $airline;

        return $this;
    }

    public function getAirline(): ?string
    {
        return $this->airline;
    }

    public function setFlightNumber(string $flightNumber): static
    {
        $this->flightNumber = $flightNumber;

        return $this;
    }

    public function getFlightNumber(): ?string
    {
        return $this->flightNumber;
    }

    public function setTravelClass(string $travelClass): static
    {
        $this->travelClass = $travelClass;

        return $this;
    }

    public function getTravelClass(): ?string
    {
        return $this->travelClass;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(Status $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
    
    public function getSeatsAvailable(): ?int
{
    return $this->seatsAvailable;
}

public function setSeatsAvailable(int $seats): static
{
    $this->seatsAvailable = $seats;
    return $this;
}

public function decrementSeats(int $count = 1): static
{
    $this->seatsAvailable = max(0, $this->seatsAvailable - $count);
    return $this;
}

    /**
     * @return Collection<int, Request>
     */
    public function getRequests(): Collection
    {
        return $this->requests;
    }

    public function addRequest(TravelRequest $request): static
    {
        if (!$this->requests->contains($request)) {
            $this->requests->add($request);
            $request->setTravel($this);
        }

        return $this;
    }

    public function removeRequest(TravelRequest $request): static
    {
        if ($this->requests->removeElement($request)) {
            // set the owning side to null (unless already changed)
            if ($request->getTravel() === $this) {
                $request->setTravel(null);
            }
        }

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getBookings(): Collection
    {
        return $this->bookings;
    }

    public function addBooking(Booking $booking): static
    {
        if (!$this->bookings->contains($booking)) {
            $this->bookings->add($booking);
            $booking->setTravel($this);
        }

        return $this;
    }

    public function removeBooking(Booking $booking): static
    {
        if ($this->bookings->removeElement($booking)) {
            // set the owning side to null (unless already changed)
            if ($booking->getTravel() === $this) {
                $booking->setTravel(null);
            }
        }

        return $this;
    }
}
