<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SecurityControllerTest extends WebTestCase
{
    public function testAfficherFormulaireConnexion(): void
    {
        // créer un faux navigateur. Client = fait action sur navigateur
        $client = static::createClient();
        
        // envoyer une requête GET vers la route /connexion
        $client->request('GET', '/connexion');

        // vérifier que la page répond correctement
        self::assertResponseIsSuccessful();

        // vérifier la présence du titre h1
        self::assertSelectorTextContains(
            'h1',
            'Please sign in'
        );

        // vérifier la présence du formulaire
        self::assertSelectorExists(
            'form'
        );

        // vérifier les champs du formulaire
        self::assertSelectorExists('input[name="_username"]');
        self::assertSelectorExists('input[name="_password"]');

        // vérifier le bouton de connexion
        self::assertSelectorTextContains(
            'button[type="submit"]',
            'Se connecter'
        );
    }
}