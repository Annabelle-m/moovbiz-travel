<?php

namespace App\Travel\Service;

use App\Booking\Enum\TripType;
use App\Travel\Exception\ProviderException;
use App\Travel\Model\TravelCriteria;
use App\Travel\Model\TravelOffer;
use Psr\Log\LoggerInterface;

/** Asks Duffel for flights when a test token is set. Everything else, and flights without Duffel, is simulated. */
final class TravelSearch
{
    public function __construct(
        private readonly DuffelFlightProvider $duffel,
        private readonly SimulatedProvider $simulation,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return list<TravelOffer> */
    public function search(TravelCriteria $criteria): array
    {
        if ($criteria->type === TripType::FLIGHT && $this->duffel->isConfigured()) {
            try {
                return $this->duffel->search($criteria);
            } catch (ProviderException $e) {
                $this->logger->error('Duffel search failed, simulated flights shown instead', ['exception' => $e]);
            }
        }

        return $this->simulation->search($criteria);
    }

    public function provider(string $name): TravelProvider
    {
        return $name === DuffelFlightProvider::NAME ? $this->duffel : $this->simulation;
    }
}
