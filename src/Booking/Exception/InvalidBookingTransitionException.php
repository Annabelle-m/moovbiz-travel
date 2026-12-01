<?php

namespace App\Booking\Exception;

use App\Booking\Enum\Status;

/** Thrown when a booking cannot move from its current status to the requested one. */
final class InvalidBookingTransitionException extends \DomainException
{
    public static function from(Status $current, Status $target): self
    {
        return new self(sprintf('A booking cannot go from "%s" to "%s".', $current->value, $target->value));
    }
}
