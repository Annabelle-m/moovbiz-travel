<?php

namespace App\Tests\Unit;

use App\Account\Entity\User;
use App\Booking\Enum\Status;
use App\Booking\Service\BookingApprovalPolicy;
use PHPUnit\Framework\TestCase;

final class BookingApprovalPolicyTest extends TestCase
{
    public function testThresholdCannotExceedTripCap(): void
    {
        $this->assertNotNull(BookingApprovalPolicy::validateSettings(1500, false, 2000));
        $this->assertNull(BookingApprovalPolicy::validateSettings(1500, false, 1500));
        $this->assertNull(BookingApprovalPolicy::validateSettings(1500, true, null));
    }

    public function testValidationOnEveryBookingIsTheDefault(): void
    {
        $policy = new BookingApprovalPolicy();
        $user = new User();

        $this->assertTrue($user->requiresValidation());
        $this->assertSame(Status::PENDING, $policy->statusFor($user, false, 50));
    }

    public function testAutomaticApprovalUnderThreshold(): void
    {
        $policy = new BookingApprovalPolicy();
        $user = (new User())->setRequiresValidation(false)->setAutoValidationThreshold(300)->setTripCap(1500);

        $this->assertSame(Status::APPROVED, $policy->statusFor($user, false, 300));
        $this->assertSame(Status::PENDING, $policy->statusFor($user, false, 301));
        $this->assertTrue($policy->exceedsCap($user, 1501));
    }
}
