<?php

namespace App\Tests\Service;

use App\Service\EmailService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailServiceTest extends TestCase
{
    public function testEnvoyerEmailConfirmation(): void 
    {
        // créer un faux mailer
        $mailer = $this->createMock(MailerInterface::class);

        // vérifier que méthode send() est appelé une fois
        $mailer->expects($this->once())
            ->method('send')
            ->with($this->callback(function(Email $email) {
                // vérivier le destinataire
                $this->assertSame(
                    'mediatheque@exemple.com',
                    $email->getTo()[0]->getAddress()
                );

                // vérifier le sujet
                $this->assertSame(
                    'Confirmez votre adresse e-mail',
                    $email->getSubject()
                );

                // vérifier le contenu HTML
                 $this->assertStringContainsString(
                    'https://exemple.com/confirmer/abc123',
                    $email->getHtmlBody()
                );
                return true;
            }));

            // injecter le faux mailer dans le service
            $service = new EmailService($mailer);

            // appeler ma méthode
            $service->envoyerEmailConfirmation(
                'mediatheque@exemple.com',
                'https://exemple.com/confirmer/abc123'
            );
    }
}