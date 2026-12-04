<?php
namespace  App\Tests\Controller;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Oeuvre;
use App\Entity\TypeOeuvre;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class OeuvreCrudControllerTest extends WebTestCase
{

    // les fonctions privées sont accessibles que par la classe et pas à l'extérieur, en revanche les fonctions de tests seront en publique pour que PHPunit puisse accéder
    private function creerAdmin(EntityManagerInterface $em): Utilisateur
    {
        $admin = new Utilisateur();
        $admin->setNom('Leroy');
        $admin->setPrenom('François');
        $admin->setEmail('admin-' . uniqid() . '@mail.com');
        $admin->setMdp('Azerty1234!');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setDateCreation(new \DateTimeImmutable());
        $admin->setDateModification(new \DateTimeImmutable());

        $em->persist($admin);
        $em->flush();

        return $admin;
    }

    // créer un utilisateur classique    
    private function creerUtilisateur(EntityManagerInterface $em): Utilisateur 
    {
        $utilisateur = new Utilisateur();
        $utilisateur->setNom('Li');
        $utilisateur->setPrenom('Nina');
        $utilisateur->setEmail('user-' . uniqid() . '@mail.com');
        $utilisateur->setMdp('Azerty1234!');
        $utilisateur->setRoles(['ROLE_USER']);
        $utilisateur->setDateCreation(new \DateTimeImmutable());
        $utilisateur->setDateModification(new \DateTimeImmutable());

        $em->persist($utilisateur);
        $em->flush();

        return $utilisateur;
    }

    // créer les données nécessaires
    private function creerDonneesTest(EntityManagerInterface $em):array 
    {
        $typeOeuvre = new TypeOeuvre();
        $typeOeuvre->setLibelle('Livre');

        $categorie = new Categorie();
        $categorie->setNom('Roman');

        $auteur = new Auteur();
        $auteur->setNom('Hugo');
        $auteur->setPrenom('Victor');

        $em->persist($typeOeuvre);
        $em->persist($categorie);
        $em->persist($auteur);
        $em->flush();

        return [$typeOeuvre, $categorie, $auteur];
    }

    // tester si l'admin peut accéder à la route /admin
    public function testAdminPeutAccederAuCrud(): void 
    {
        $client = static::createClient();
        $em = static::getContainer()
            ->get(EntityManagerInterface::class);

        $admin = $this->creerAdmin($em);
        $client->loginUser($admin);
        $client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/oeuvre');
    }

    // un utilisateur classique ne peut pas accéder à /admin
    public function testUtilisateurNePeutPasAccederAuCrud(): void 
    {
        $client = static::createClient();
        $em = static::getContainer()
            ->get(EntityManagerInterface::class);

        $utilisateur = $this->creerUtilisateur($em);
        $client->loginUser($utilisateur);
        $client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
    }

    // // créer une oeuvre
    public function testCreationOeuvre(): void 
    {

        // créer un admin pour se connecter à dashboard
        $client = static::createClient();
        $em = static::getContainer()
            ->get(EntityManagerInterface::class);

        $admin = $this->creerAdmin($em);
        $client->loginUser($admin);

        // préparer les données nécessaires pour ajouter une oeuvre
        [$typeOeuvre, $categorie, $auteur] = $this->creerDonneesTest($em);

        // créer une oeuvre
        $oeuvre = new Oeuvre();
        $oeuvre->setTitre('Les Misérables');
        $oeuvre->setDateSortie(new \DateTimeImmutable('1862-01-01 00:00:00'));
        $oeuvre->setTypeOeuvre($typeOeuvre);
        $oeuvre->addCategorie($categorie);
        $oeuvre->addAuteur($auteur);

        $em->persist($oeuvre);
        $em->flush();

        // vérifier si l'oeuvre a réellement été enregistrée
        $id = $oeuvre->getId();
        self::assertNotNull($id);

        $em->clear();

        // récuperer l'oeuvre de la BDD
        $oeuvreEnBase = $em->getRepository(Oeuvre::class)
            ->find($id);
        self::assertNotNull($oeuvreEnBase);

        self::assertSame(
            'Les Misérables',
            $oeuvreEnBase->getTitre()
        );

        self::assertCount(1, $oeuvreEnBase->getCategories());
        self::assertCount(1, $oeuvreEnBase->getAuteurs());
    }

    // modifier l'oeuvre
    public function testModificationOeuvre()
    {
        // créer un admin pour se connecter à dashboard
        $client = static::createClient();
        $em = static::getContainer()
            ->get(EntityManagerInterface::class);

        $admin = $this->creerAdmin($em);
        $client->loginUser($admin);

        // préparer les données nécessaires pour ajouter une oeuvre
        [$typeOeuvre, $categorie, $auteur] = $this->creerDonneesTest($em);

        // créer une oeuvre
        $oeuvre = new Oeuvre();
        $oeuvre->setTitre('Les Misérables');
        $oeuvre->setDateSortie(new \DateTimeImmutable('1862-01-01 00:00:00'));
        $oeuvre->setTypeOeuvre($typeOeuvre);
        $oeuvre->addCategorie($categorie);
        $oeuvre->addAuteur($auteur);

        $em->persist($oeuvre);
        $em->flush();

        // vérifier si l'oeuvre a réellement été enregistrée
        $id = $oeuvre->getId();
       
        // modifier l'oeuvre
       $oeuvre->setTitre('Nouveau titre');
       $oeuvre->addCategorie($categorie);
       $oeuvre->addAuteur($auteur);

       $em->flush();
       $em->clear();

       $oeuvreModifiee = $em->getRepository(Oeuvre::class)
            ->find($id);

        self::assertSame(
            'Nouveau titre',
            $oeuvreModifiee->getTitre()
        );

        self::assertCount(1, $oeuvreModifiee->getCategories());
        self::assertCount(1, $oeuvreModifiee->getAuteurs());
    }

    //supprimer l'oeuvre
    public function testSuppressionOeuvre()
    {
        // créer un admin pour se connecter à dashboard
        $client = static::createClient();
        $em = static::getContainer()
            ->get(EntityManagerInterface::class);

        $admin = $this->creerAdmin($em);
        $client->loginUser($admin);

        // préparer les données nécessaires pour ajouter une oeuvre
        [$typeOeuvre, $categorie, $auteur] = $this->creerDonneesTest($em);

        // créer une oeuvre
        $oeuvre = new Oeuvre();
        $oeuvre->setTitre('Les Misérables');
        $oeuvre->setDateSortie(new \DateTimeImmutable('1862-01-01 00:00:00'));
        $oeuvre->setTypeOeuvre($typeOeuvre);
        $oeuvre->addCategorie($categorie);
        $oeuvre->addAuteur($auteur);

        $em->persist($oeuvre);
        $em->flush();

        // vérifier si l'oeuvre a réellement été enregistrée
        $id = $oeuvre->getId();

        // supprimer l'oeuvre
        $em->remove($oeuvre);
        $em->flush();
        $em->clear();

        $oeuvreSupprimee = $em->getRepository(Oeuvre::class)
            ->find($id);
        self::assertNull($oeuvreSupprimee);
    }
}