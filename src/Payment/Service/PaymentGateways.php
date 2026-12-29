<?php

namespace App\Payment\Service;

/** Stripe when a test key is set, the built-in fake bank otherwise. */
final class PaymentGateways
{
    public function __construct(
        private readonly StripePaymentGateway $stripe,
        private readonly DemoPaymentGateway $demo,
    ) {
    }

    public function current(): PaymentGateway
    {
        return $this->stripe->isConfigured() ? $this->stripe : $this->demo;
    }

    public function get(?string $name): PaymentGateway
    {
        return $name === StripePaymentGateway::NAME ? $this->stripe : $this->demo;
    }
}
