<?php 

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailService 
{
    public function __construct(
        private MailerInterface $mailer
    ){
        
    }

    // Envoyer mail de bienvenue
    // public function envoyerEmailBienvenue(string $emailUtilisateur):void
    // {
    //     $email = (new Email())
    //         ->from('mediatheque@exemple.com')
    //         ->to($emailUtilisateur)
    //         ->subject('Bienvenue dans notre médiathèque !')
    //         ->text('Bienvenue ! Votre compte a bien été créé.');

    //         $this->mailer->send($email);

    // }

    // envoyer le mail avec le lien de confirmation du compte
    public function envoyerEmailConfirmation(
        string $destinataire,
        string $urlConfirmation
    ): void
    {
        $email = (new Email())
            ->from('mediatheque@exemple.com')
            ->to($destinataire)
            ->subject('Confirmez votre adresse e-mail')
            ->html(
                '<h1>Bienvenue à la médiathèque !</h1>
                <p>Pour activer votre compte cliquez sur le lien : </p>
                <p><a href="' . htmlspecialchars($urlConfirmation, ENT_QUOTES, 'UTF-8') . '">Confirmer mon </a></p>'
            );
            $this->mailer->send($email);
            
    }
}