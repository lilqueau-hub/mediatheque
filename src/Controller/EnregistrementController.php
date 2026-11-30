<?php

namespace App\Controller;

use App\DTO\InscriptionDTO;
use App\Service\InscriptionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface; 

final class EnregistrementController extends AbstractController
{
    #[Route('/enregistrement', name: 'app_enregistrement')]
    public function enregistrement(Request $request, InscriptionService $inscriptionService, ValidatorInterface $validator): Response
    {
        // on vérifie si la méthode est bien POST et on récupère les données saisies dans les champs
        if ($request->isMethod('POST')) {
            $email = trim($request->request->get('email'));
            $mdp = trim($request->request->get('mdp'));
            $nom = trim($request->request->get('nom'));
            $prenom = trim($request->request->get('prenom'));

            // vérifier token csrf
            if (!$this->isCsrfTokenValid(
                'register',
                $request->request->get('_csrf_token')
            )) {
                throw $this->createAccessDeniedExeption('Token CSRF invalide');
            }

            // créer DTO et récuperer les données du formulaire
            $dto = new InscriptionDTO();
            $dto->nom = trim((string) $request->request->get('nom'));
            $dto->prenom = trim((string) $request->request->get('prenom'));
            $dto->email = trim((string) $request->request->get('email'));
            $dto->mdp = trim((string) $request->request->get('mdp'));
            $dto->confirmationMdp = trim((string) $request->request->get('confirmationMdp'));
            $dto->accepteCgu = $request->request->get('accepteCgu') === '1';

            // valider les données
            $erreurs = $validator->validate($dto);
            if (count($erreurs) > 0) {
                foreach($erreurs as $erreur){
                    $this->addFlash('error', $erreur->getMessage());
                }
                 return $this->redirectToRoute('app_connexion');
            }

            //  Appeler le service pour effectuer l'inscription
            $inscriptionReussie = $inscriptionService->inscrireUtilisateur($dto);

            if (!$inscriptionReussie){
                $this->addFlash('error', "Cette adresse email existe déjà.");
                return $this->redirectToRoute('app_enregistrement');
            }
            $this->addFlash('success', 'Votre compte a été créé. Un e-mail de confirmation vous a été envoyé. Consultez votre boîte mail.');

            return $this->redirectToRoute('app_connexion');
        }

         return $this->render('enregistrement/enregistrement.html.twig');
    }
}
