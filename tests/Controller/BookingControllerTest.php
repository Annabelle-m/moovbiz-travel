<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class BookingControllerTest extends WebTestCase
{
    /**
     * La route /booking n'existe pas encore.
     * Symfony doit donc retourner une 404.
     */
    public function testBookingRouteDoesNotExist(): void
    {
        $client = static::createClient();
        $client->request('GET', '/booking');

        $this->assertResponseStatusCodeSame(404);
    }
}
