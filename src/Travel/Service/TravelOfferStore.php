<?php

namespace App\Travel\Service;

use App\Travel\Model\TravelCriteria;
use App\Travel\Model\TravelOffer;
use Symfony\Component\HttpFoundation\RequestStack;

/** Keeps the last results on the server: the browser only sends back an offer id, never a price. */
final class TravelOfferStore
{
    private const SESSION_KEY = 'travel_search';
    private const LIFETIME_SECONDS = 1200;

    public function __construct(private readonly RequestStack $requests)
    {
    }

    /** @param list<TravelOffer> $offers */
    public function save(TravelCriteria $criteria, array $offers): void
    {
        $this->requests->getSession()->set(self::SESSION_KEY, ['at' => time(), 'criteria' => $criteria, 'offers' => $offers]);
    }

    /** @return array{TravelCriteria, TravelOffer}|null null when the offer is unknown or too old */
    public function find(string $offerId): ?array
    {
        $search = $this->requests->getSession()->get(self::SESSION_KEY);
        if (!$search || $search['at'] < time() - self::LIFETIME_SECONDS) {
            return null;
        }
        foreach ($search['offers'] as $offer) {
            if ($offer->id === $offerId) {
                return [$search['criteria'], $offer];
            }
        }

        return null;
    }
}
