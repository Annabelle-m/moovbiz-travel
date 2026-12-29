<?php

namespace App\Payment\Model;

final class PaymentSession
{
    public function __construct(
        public readonly string $reference,
        /** Page where the traveller pays. */
        public readonly string $url,
    ) {
    }
}
