<?php
namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class InscriptionDTO
{
    #[Assert\NotBlank(message: "Le nom est obligatoire.")]
    public ?string $nom = null;

   #[Assert\NotBlank(message: "Le prénom est obligatoire.")]
    public ?string $prenom = null;
    
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "Adresse email invalide")]
    public ?string $email = null;

    #[Assert\NotBlank(message: "Le mot de passe est obligatoire.")]
    #[Assert\Length(min:10, minMessage: "Le mot de passe doit contenir au moins 10 caractères.")]
    public ?string $mdp = null;

     #[Assert\NotBlank(message: "Confirmez le mot de passe.")]
     public ?string $confirmationMdp = null;

      #[Assert\NotBlank(message: "Vous devez accepter les conditions générales d'utilisation.")]
      public ?bool $accepteCgu = false;

      #[Assert\Callback]
      public function verifierConfirmationMdp(ExecutionContextInterface $context): void 
      {
        if ($this->mdp !== $this->confirmationMdp) {
            $context->buildViolation("Les deux mots de passe ne sont pas idéntiques.")
                ->atPath('confirmationMdp')
                ->addViolation();
        }
      }
}