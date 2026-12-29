<?php

namespace App\Tests\Unit;

use App\Booking\Exception\InvalidBookingRequestException;
use App\Booking\Service\TripDates;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TripDatesTest extends TestCase
{
    public function testValidTrips(): void
    {
        $today = date('Y-m-d');

        self::assertNull(TripDates::fromInput($today)->return);
        self::assertSame($today, TripDates::fromInput($today, $today)->return?->format('Y-m-d'));
    }

    #[DataProvider('invalidTrips')]
    public function testInvalidTripsAreRefused(string $departure, string $return): void
    {
        $this->expectException(InvalidBookingRequestException::class);
        TripDates::fromInput($departure, $return);
    }

    public static function invalidTrips(): iterable
    {
        $day = static fn (string $offset): string => date('Y-m-d', strtotime($offset));

        yield 'past departure' => [$day('-1 day'), ''];
        yield 'return before departure' => [$day('+5 days'), $day('+4 days')];
        yield 'not a date' => ['demain', ''];
        yield 'impossible date' => [date('Y', strtotime('+1 year')) . '-02-31', ''];
        yield 'malformed return' => [$day('+5 days'), 'x'];
    }
}
