<?php

namespace App\Flight\Exception;

/** The flight supplier did not answer, refused the request or no longer sells the flight. */
final class FlightProviderException extends \RuntimeException
{
}
