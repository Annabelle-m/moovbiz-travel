<?php

namespace App\Booking\Exception;

/** The search data (cities, date, class) is missing: the user has to start over. */
final class IncompleteBookingDataException extends InvalidBookingRequestException
{
}
