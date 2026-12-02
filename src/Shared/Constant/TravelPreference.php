<?php

namespace App\Shared\Constant;

/** Choices offered in the "travel preferences" section of the profile. */
final class TravelPreference
{
    public const CABIN_ECONOMY = 'economy';
    public const CABIN_PREMIUM = 'premium';
    public const CABIN_BUSINESS = 'business';
    public const DEFAULT_CABIN = self::CABIN_ECONOMY;

    /** @var array<string, string> value => label */
    public const CABINS = [
        self::CABIN_ECONOMY => 'Économique',
        self::CABIN_PREMIUM => 'Premium',
        self::CABIN_BUSINESS => 'Affaires',
    ];

    /** @var array<string, string> IATA code => label */
    public const AIRPORTS = [
        'BOD' => 'Bordeaux, France (BOD)',
        'CDG' => 'Paris, France (CDG)',
        'LYS' => 'Lyon, France (LYS)',
    ];

    private function __construct()
    {
    }
}
