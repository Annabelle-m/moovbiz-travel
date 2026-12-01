<?php

namespace App\Shared\Constant;

/** Twig layouts selected according to the user's role. */
final class Template
{
    public const ADMIN_LAYOUT = 'dashboard/admin/dashboard_layout.html.twig';
    public const CONSULTANT_LAYOUT = 'dashboard/consultant/dashboard_layout.html.twig';

    private function __construct()
    {
    }
}
