<?php

namespace App\Shared\Constant;

/** Flash message types. They match the CSS classes of the `flash` Twig component. */
final class FlashType
{
    public const SUCCESS = 'success';
    public const ERROR = 'error';
    public const INFO = 'info';
    public const DANGER = 'danger';

    private function __construct()
    {
    }
}
