<?php

namespace App\Shared\Constant;

/** Business limits (no magic numbers in the code). */
final class Limit
{
    public const INVITATION_VALIDITY_HOURS = 48;
    public const PASSWORD_RESET_VALIDITY_HOURS = 1;
    public const RESET_TOKEN_BYTES = 32;
    public const RANDOM_PASSWORD_BYTES = 32;
    public const TOP_DESTINATIONS = 10;
    public const BIRTH_YEAR_RANGE = 100;

    private function __construct()
    {
    }
}
