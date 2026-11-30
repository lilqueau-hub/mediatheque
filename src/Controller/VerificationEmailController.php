<?php

namespace App\Controller;

// use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final class VerificationEmailController extends AbstractController
{
    #[Route('/verifier-email', name: 'app_verification_email', methods: ['GET'])]
    public function verifierEmail(
        Request $request,
        EntityManagerInterface $em,
        VerifyEmailHelperInterface $verifyEmailHelper,
        UtilisateurRepository $utilisateurRepository
    ): Response
    {
        // récuperer id de l'utilisateur qui veut créer un compte
        $id = $request->query->get('id');

        if (!$id) {
            throw $this->createNotFoundException('Identifiant manquant');
        }

        // v1
        // $utilisateur = $em->getRepository(Utilisateur::class)->find($id);

        // v2
        $utilisateur = $utilisateurRepository->find($id);
        if (!$utilisateur) {
             throw $this->createNotFoundException('Utilisateur introuvable');
        }

        // vérifier si le compte est déjà confirmé
        if ($utilisateur->isEstConfirme()) {
            $this->addFlash('success', 'Votre compte est déjà confirmé.');
            return $this->redirectToRoute('app_connexion');
        }

        try {
            $verifyEmailHelper->validateEmailConfirmationFromRequest(
                $request,
                $utilisateur->getId(),
                $utilisateur->getEmail(),
            );
        }
        catch (VerifyEmailExceptionInterface $exception)
        {
            $this->addFlash('error', 'Le lien de confirmation est invalide ou a expiré.');

             return $this->redirectToRoute('app_connexion');
        }

        // confirmer le compte
        $utilisateur->setEstConfirme(true);
        $em->flush();
        $this->addFlash('success', 'Votre adresse e-mail est confirmé. Vous pouvez vous connecter.');

        return $this->redirectToRoute('app_connexion');
    }

    public function genererLienConfirmation()
}