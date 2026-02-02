<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminControllerTest extends WebTestCase
{
    /**
     * La route /admin n'existe pas dans l'application.
     * On vérifie donc que Symfony retourne bien une 404.
     */
    public function testAdminRouteDoesNotExist(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');

        $this->assertResponseStatusCodeSame(404);
    }
}
