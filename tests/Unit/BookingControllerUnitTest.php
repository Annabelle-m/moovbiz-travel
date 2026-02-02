<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BookingControllerUnitTest extends WebTestCase
{
    public function testBookingPageReturns404(): void
    {
        $client = static::createClient();
        $client->request('GET', '/booking');

        $this->assertResponseStatusCodeSame(404);
    }
}
