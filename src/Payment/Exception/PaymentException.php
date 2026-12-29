<?php

namespace App\Payment\Exception;

/** A payment, a ticket or a refund could not go through. The message can be shown to the user. */
final class PaymentException extends \RuntimeException
{
}
