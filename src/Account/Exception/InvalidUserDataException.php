<?php

namespace App\Account\Exception;

/** Submitted account data is invalid; the message is safe to show to the admin. */
class InvalidUserDataException extends \DomainException
{
}
