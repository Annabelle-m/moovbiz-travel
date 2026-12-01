<?php

namespace App\Account\Exception;

/** Raised when an operation would leave the application without any active administrator. */
final class LastAdminException extends \DomainException
{
}
