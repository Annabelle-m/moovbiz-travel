<?php

namespace App\Flight\Service;

use App\Flight\Exception\FlightProviderException;
use App\Flight\Model\FlightCriteria;
use App\Flight\Model\FlightOffer;
use Psr\Log\LoggerInterface;

/** Asks Duffel when a test token is set, and falls back on simulated flights. */
final class FlightSearch
{
    public function __construct(
        private readonly DuffelFlightProvider $duffel,
        private readonly SimulatedFlightProvider $simulation,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return list<FlightOffer> */
    public function search(FlightCriteria $criteria): array
    {
        if ($this->duffel->isConfigured()) {
            try {
                return $this->duffel->search($criteria);
            } catch (FlightProviderException $e) {
                $this->logger->error('Duffel search failed, simulated flights shown instead', ['exception' => $e]);
            }
        }

        return $this->simulation->search($criteria);
    }

    public function provider(string $name): FlightProvider
    {
        return $name === DuffelFlightProvider::NAME ? $this->duffel : $this->simulation;
    }
}
