<?php

namespace App\Payment\Service;

use App\Booking\Entity\Booking;
use App\Payment\Exception\PaymentException;
use App\Payment\Model\PaymentSession;

/** A way to pay a booking. No gateway of this project moves real money. */
interface PaymentGateway
{
    /** Name stored on bookings, so that a refund goes through the gateway that took the payment. */
    public function name(): string;

    /**
     * @param string $returnUrl where the traveller comes back after paying
     * @param string $cancelUrl where the traveller comes back without paying
     *
     * @throws PaymentException
     */
    public function start(Booking $booking, string $returnUrl, string $cancelUrl): PaymentSession;

    /** @throws PaymentException */
    public function isPaid(Booking $booking): bool;

    /**
     * Makes an unpaid payment page unusable.
     *
     * @throws PaymentException when it is too late or the gateway is down
     */
    public function close(Booking $booking): void;

    /** @throws PaymentException */
    public function refund(Booking $booking): void;
}
