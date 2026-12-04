<?php
namespace App\Tests\Service;


use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Entity\Oeuvre;
use App\Entity\TypeOeuvre;
use App\Entity\Utilisateur;
use App\Enum\StatutReservation;
use App\Service\EmpruntService;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class EmpruntServiceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private EmpruntService $empruntService;

    // s'execute avant le test
    protected function setUp(): void 
    {
        parent::setUp();

        // démarrer le noyau de Symfony
        self::bootKernel();

        // récuperer le container de services
        $container = static::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->empruntService = $container->get(EmpruntService::class);

        // démarrer transaction SQL
        $this->em->getConnection()->beginTransaction();
    }

    // s'execute après chaque test
    protected function tearDown(): void 
    {
        // annuler les modifications effectuées pendant le test
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }

        parent::tearDown();
    }

    // créer les données nécessaires aux tests
    private function creerDonneesReservation(): array 
    {
        // créer un utilisateur
        $utilisateur = new Utilisateur();
        $utilisateur->setNom('Dupont');
        $utilisateur->setPrenom('Alice');
        $utilisateur->setEmail('alice.d@mail.com');
        $utilisateur->setMdp('Azerty123!');
        $utilisateur->setDateCreation(new \DateTimeImmutable());
        $utilisateur->setDateModification(new \DateTimeImmutable());

        // créer un type/support d'oeuvre
        $typeOeuvre = new TypeOeuvre();
        $typeOeuvre->setLibelle('Livre');

        // créer une oeuvre
        $oeuvre = new Oeuvre();
        $oeuvre->setTitre('Le livre de test');
        $oeuvre->setDateSortie(new \DateTimeImmutable('2020-05-05'));
        $oeuvre->setTypeOeuvre($typeOeuvre);

        // créer un exemplaire disponible
        $exemplaire = new Exemplaire();
        $exemplaire->setCodeInventaire('AA-01');
        $exemplaire->setDisponibilite(true);
        $exemplaire->setOeuvre($oeuvre);

        // demander Doctrine enregistrer les objets
        $this->em->persist($utilisateur);
        $this->em->persist($typeOeuvre);
        $this->em->persist($oeuvre);
        $this->em->persist($exemplaire);

        $this->em->flush();

        return [$utilisateur, $oeuvre, $exemplaire];
    }

    // créer les tests
    public function testerReservationOeuvre(): void 
    {
        // préparer les données
        [$utilisateur, $oeuvre, $exemplaire] = $this->creerDonneesReservation();

        // appeler le service d'emprunt/réservation
        $emprunt = $this->empruntService->reserverOeuvre(
            $utilisateur,
            $oeuvre
        );

        // vérifier que le service retourne un Emprunt
        self::assertInstanceOf(Emprunt::class, $emprunt);

        // vérifier l'utilisateur associé
        self::assertSame(
            $utilisateur,
            $emprunt->getUtilisateur()
        );

        // vérifier l'exemplaire associé
        self::assertSame(
            $exemplaire,
            $emprunt->getExemplaire()
        );

        // vérifier le statut de la réservation
        self::assertSame(
            StatutReservation::RESERVE,
            $emprunt->getStatutReservation()
        );

        // vérifier que l'exemplaire est devenu indisponible
        self::assertFalse(
            $exemplaire->isDisponibilite()
        );

        // récuperer les IDs
        $idEmprunt = $emprunt->getId();
        $idExemplaire = $exemplaire->getId();
        $idUtilisateur = $utilisateur->getId();

        // vider le contexte de Doctrine
        $this->em->clear();

        // chercher l'emprunt dans la BDD
        $empruntEnBase = $this->em
            ->getRepository(Emprunt::class)
            ->find($idEmprunt);

        self::assertNotNull($empruntEnBase);

        self::assertSame(
            $idUtilisateur,
            $empruntEnBase->getUtilisateur()->getId()
        );

        // récuperer l'exemplaire
        $exemplaireEnBase = $this->em
            ->getRepository(Exemplaire::class)
            ->find($idExemplaire);

        self::assertNotNull($exemplaireEnBase);

        // vérifier la disponibilité de l'exemplaire
        self::assertFalse($exemplaireEnBase->isDisponibilite());
    }

    // test 2 : la réservation échoue si l'exemplaire est indisponible 
    public function testerReservationOeuvreIndisponible(): void
    {
        // préparer les données
        [$utilisateur, $oeuvre, $exemplaire] = $this->creerDonneesReservation();

        // rendre l'exemplaire indisponible
        $exemplaire->setDisponibilite(false);

        $this->em->flush();

        // compter les emprunts avant de tester
        $nbAvant = $this->em
            ->getRepository(Emprunt::class)
            ->count([]);

        // vérifier que service déclenche l'erreur
        try{
            $this->empruntService->reserverOeuvre(
                $utilisateur,
                $oeuvre
            );
            self::fail('Une RunTimeException était attendu.');
        } catch(\RuntimeException $exception) {
            self::assertSame(
                'Aucun exemplaire disponible.',
                $exception->getMessage()
            );
        }

        // compter les emprunts après le test
        $nbApres = $this->em
            ->getRepository(Emprunt::class)
            ->count([]);

        // vérifier que l'emprunt n'a pas été créé
        self::assertSame($nbAvant, $nbApres);
    }
}