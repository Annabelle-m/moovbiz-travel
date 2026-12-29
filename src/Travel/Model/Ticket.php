<?php

namespace App\Travel\Model;

final class Ticket
{
    public function __construct(
        /** Booking reference shown to the traveller (PNR). */
        public readonly string $reference,
        /** Supplier order id, needed to cancel. */
        public readonly string $orderId,
    ) {
    }
}
