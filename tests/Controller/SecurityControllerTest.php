<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/security');

        self::assertResponseIsSuccessful();

        self::assertSelectorTextContains(
            'h1',
            'Please sign in'            
        );

        // formulaire
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('form[name="_username"]');
        $this->assertSelectorExists('form[name="_password"]');
        $this->assertSelectorExists('form#seconnecter-form');

        self::assertSelectorTextContains(
            'form#seconnecter-form',
            'Se connecter'
        );

    }
}