<?php

namespace App\Shared\Constant;

/** Security roles. Keep the values in sync with config/packages/security.yaml (role_hierarchy). */
final class Role
{
    public const ADMIN = 'ROLE_ADMIN';
    public const CONSULTANT = 'ROLE_CONSULTANT';
    public const USER = 'ROLE_USER';
    public const TRAVELER = 'ROLE_TRAVELER';

    private function __construct()
    {
    }
}
