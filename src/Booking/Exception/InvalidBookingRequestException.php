<?php

namespace App\Booking\Exception;

/** The submitted flight selection cannot become a booking (missing flight, over the trip cap…). */
class InvalidBookingRequestException extends \DomainException
{
}
