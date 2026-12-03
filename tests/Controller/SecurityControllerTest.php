<?php

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Tests fonctionnels de l'inscription, de la connexion et de la déconnexion.
 */
class SecurityControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Base propre avant chaque test
        $this->em->createQuery('DELETE FROM App\Entity\Reservation')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Utilisateur')->execute();
    }

    public function testInscriptionCreeLeCompteEtConnecte(): void
    {
        $this->client->request('GET', '/fr/inscription');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('S’inscrire', [
            'registration_form[prenom]' => 'Alice',
            'registration_form[nom]' => 'Martin',
            'registration_form[email]' => 'alice@example.com',
            'registration_form[plainPassword][first]' => 'motdepasse1',
            'registration_form[plainPassword][second]' => 'motdepasse1',
        ]);

        self::assertResponseRedirects();
        $utilisateur = static::getContainer()->get(UtilisateurRepository::class)->findOneBy(['email' => 'alice@example.com']);
        self::assertNotNull($utilisateur);
        // Date d'inscription renseignée automatiquement, mot de passe haché
        self::assertNotNull($utilisateur->getDateInscription());
        self::assertNotSame('motdepasse1', $utilisateur->getPassword());

        // L'internaute est connecté : son nom apparaît dans le menu
        $this->client->followRedirect();
        while ($this->client->getResponse()->isRedirect()) {
            $this->client->followRedirect();
        }
        self::assertSelectorTextContains('nav', 'Alice Martin');
        self::assertSelectorTextContains('.alert-success', 'Votre compte a bien été créé');
    }

    public function testInscriptionInvalideAfficheLesErreursTraduites(): void
    {
        $this->client->request('GET', '/en/inscription');
        $this->client->submitForm('Sign up', [
            'registration_form[prenom]' => '',
            'registration_form[nom]' => 'Martin',
            'registration_form[email]' => 'pas-un-email',
            'registration_form[plainPassword][first]' => 'court',
            'registration_form[plainPassword][second]' => 'different',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'The first name is required.');
        self::assertSelectorTextContains('body', 'is not valid');
        self::assertSelectorTextContains('body', 'The two passwords do not match.');
        self::assertSelectorTextContains('.alert-danger', 'The form contains errors');
    }

    public function testConnexionEtDeconnexion(): void
    {
        $this->creerUtilisateur('bob@example.com', 'motdepasse1');

        $this->client->request('GET', '/fr/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => 'bob@example.com',
            '_password' => 'motdepasse1',
        ]);
        self::assertResponseRedirects('/fr/');
        $this->client->followRedirect();
        self::assertSelectorTextContains('nav', 'Bob Durand');

        $this->client->request('GET', '/fr/deconnexion');
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('nav', 'Connexion');
    }

    public function testConnexionAvecMauvaisMotDePasse(): void
    {
        $this->creerUtilisateur('bob@example.com', 'motdepasse1');

        $this->client->request('GET', '/fr/connexion');
        $this->client->submitForm('Se connecter', [
            '_username' => 'bob@example.com',
            '_password' => 'mauvais',
        ]);
        $this->client->followRedirect();
        // Message d'erreur de Symfony, traduit grâce au domaine « security »
        self::assertSelectorTextContains('.alert-danger', 'Identifiants invalides');
    }

    public function testInscriptionAvecUnEmailDejaUtiliseEstRefusee(): void
    {
        $this->creerUtilisateur('bob@example.com', 'motdepasse1');

        $this->client->request('GET', '/fr/inscription');
        $this->client->submitForm('S’inscrire', [
            'registration_form[prenom]' => 'Robert',
            'registration_form[nom]' => 'Durand',
            'registration_form[email]' => 'bob@example.com',
            'registration_form[plainPassword][first]' => 'motdepasse1',
            'registration_form[plainPassword][second]' => 'motdepasse1',
        ]);

        // Contrainte UniqueEntity : aucun second compte n'est créé
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Un compte existe déjà avec cette adresse email.');
        self::assertCount(1, static::getContainer()->get(UtilisateurRepository::class)->findBy(['email' => 'bob@example.com']));
    }

    private function creerUtilisateur(string $email, string $motDePasse): Utilisateur
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $utilisateur = (new Utilisateur())
            ->setPrenom('Bob')
            ->setNom('Durand')
            ->setEmail($email);
        $utilisateur->setPassword($hasher->hashPassword($utilisateur, $motDePasse));
        $this->em->persist($utilisateur);
        $this->em->flush();

        return $utilisateur;
    }
}
