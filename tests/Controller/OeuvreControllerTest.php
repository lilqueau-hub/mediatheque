<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class OeuvreControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/oeuvre');

        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains(
            'h1',
            'La liste des oeuvres'
        );
    }
}
