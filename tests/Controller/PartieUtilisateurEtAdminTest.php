<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\EvenementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Tests fonctionnels : réservation, mes réservations, mon compte et administration.
 */
class PartieUtilisateurEtAdminTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Categorie $categorie;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        foreach ([Reservation::class, Evenement::class, Categorie::class, Utilisateur::class] as $entite) {
            $this->em->createQuery('DELETE FROM '.$entite)->execute();
        }

        $this->categorie = (new Categorie())->setNom('Concert');
        $this->em->persist($this->categorie);
        $this->em->flush();
    }

    public function testReservationPuisAnnulation(): void
    {
        $utilisateur = $this->creerUtilisateur('client@example.com');
        $evenement = $this->creerEvenement(5);
        $this->client->loginUser($utilisateur);

        // Plus de places qu'il n'en reste : refusé
        $this->client->request('GET', '/fr/evenement/'.$evenement->getId());
        $this->client->submitForm('Réserver', ['reservation[nbPlaces]' => 6]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Il ne reste que 5 place(s)');

        // Réservation valide : l'utilisateur connecté est attribué automatiquement
        $this->client->submitForm('Réserver', ['reservation[nbPlaces]' => 2]);
        self::assertResponseRedirects('/fr/mes-reservations');
        $crawler = $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Votre réservation est enregistrée.');
        self::assertSelectorTextContains('tbody', 'Concert test');
        self::assertSelectorTextContains('tbody', '30,00');

        $reservation = $this->em->getRepository(Reservation::class)->findOneBy([]);
        self::assertSame($utilisateur->getId(), $reservation->getUtilisateur()->getId());

        // Annulation sans jeton CSRF valide : refusée
        $this->client->request('POST', '/fr/mes-reservations/'.$reservation->getId().'/annuler', ['_token' => 'faux']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'jeton de sécurité');

        // Annulation avec le bouton (jeton valide)
        $crawler = $this->client->request('GET', '/fr/mes-reservations');
        $this->client->submit($crawler->selectButton('Annuler')->form());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'annulée');
        $this->em->clear();
        self::assertFalse($this->em->getRepository(Reservation::class)->find($reservation->getId())->isEtat());
    }

    public function testModificationDuProfil(): void
    {
        $this->client->loginUser($this->creerUtilisateur('ancien@example.com'));
        $this->client->request('GET', '/en/mon-compte');
        $this->client->submitForm('Save', [
            'profil[prenom]' => 'Nouveau',
            'profil[nom]' => 'Nom',
            'profil[email]' => 'nouveau@example.com',
        ]);
        self::assertResponseRedirects('/en/mon-compte');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-success', 'Your profile has been updated.');
        self::assertSelectorTextContains('nav', 'Nouveau Nom');
    }

    public function testAdministrationReserveeAuxAdmins(): void
    {
        $this->client->request('GET', '/fr/admin/evenement');
        self::assertResponseRedirects('/fr/connexion');

        $this->client->loginUser($this->creerUtilisateur('client@example.com'));
        $this->client->request('GET', '/fr/admin/evenement');
        self::assertResponseStatusCodeSame(403);

        // Le SUPER_ADMIN hérite des droits de l'ADMIN
        $this->client->loginUser($this->creerUtilisateur('super@example.com', ['ROLE_SUPER_ADMIN']));
        $this->client->request('GET', '/fr/admin/evenement');
        self::assertResponseIsSuccessful();
    }

    public function testAjoutAvecAfficheEtSuppressionDuFichier(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@example.com', ['ROLE_ADMIN']));

        // Petite image PNG valide (1 × 1 pixel)
        $png = tempnam(sys_get_temp_dir(), 'aff');
        file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

        $this->client->request('GET', '/fr/admin/evenement/ajouter');
        $this->client->submitForm('Enregistrer', [
            'evenement[titre]' => 'Nouvel événement',
            'evenement[description]' => 'Une description suffisamment longue.',
            'evenement[dateEvenement]' => (new \DateTimeImmutable('+10 days'))->format('Y-m-d\TH:i'),
            'evenement[lieu]' => 'Lyon',
            'evenement[nbPlaces]' => 50,
            'evenement[prix]' => '12.50',
            'evenement[categorie]' => $this->categorie->getId(),
            'evenement[affiche]' => new UploadedFile($png, 'Mon affiche.png', 'image/png', null, true),
        ]);
        self::assertResponseRedirects();

        $evenement = static::getContainer()->get(EvenementRepository::class)->findOneBy(['titre' => 'Nouvel événement']);
        $fichier = static::getContainer()->getParameter('affiches_directory').'/'.$evenement->getAffiche();
        // Nom unique : nom d'origine nettoyé + identifiant unique
        self::assertMatchesRegularExpression('/^[a-z0-9-]+-[0-9a-f]{13}.png$/', $evenement->getAffiche());
        self::assertFileExists($fichier);

        // Suppression depuis la liste : le fichier est supprimé par l'événement Doctrine
        $crawler = $this->client->request('GET', '/fr/admin/evenement');
        $this->client->submit($crawler->selectButton('Supprimer')->form());
        self::assertResponseRedirects('/fr/admin/evenement');
        self::assertFileDoesNotExist($fichier);
    }

    public function testCategorieUtiliseeNonSupprimable(): void
    {
        $this->creerEvenement(10);
        $this->client->loginUser($this->creerUtilisateur('admin@example.com', ['ROLE_ADMIN']));

        $crawler = $this->client->request('GET', '/fr/admin/categorie');
        $this->client->submit($crawler->selectButton('Supprimer')->form());
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'ne peut pas être supprimée');
    }

    public function testPagesSuperAdminEtErreurs(): void
    {
        $evenement = $this->creerEvenement(2);
        $client = $this->creerUtilisateur('client@example.com');
        $reservation = (new Reservation())->setNbPlaces(2);
        $client->addReservation($reservation);
        $evenement->addReservation($reservation);
        $this->em->persist($reservation);
        $this->em->flush();

        // Un ADMIN n'a pas accès aux pages SUPER_ADMIN : page 403 personnalisée
        $this->client->loginUser($this->creerUtilisateur('admin@example.com', ['ROLE_ADMIN']));
        $this->client->request('GET', '/fr/super-admin/complets');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($this->creerUtilisateur('super@example.com', ['ROLE_SUPER_ADMIN']));
        $this->client->request('GET', '/fr/super-admin/complets');
        self::assertSelectorTextContains('tbody', 'Concert test');
        $this->client->request('GET', '/fr/super-admin/evenement/'.$evenement->getId().'/reservations');
        self::assertSelectorTextContains('tbody', 'Test Test');
        $this->client->request('GET', '/fr/super-admin/inscrits-aujourdhui');
        self::assertSelectorTextContains('tbody', 'super@example.com');
    }

    /** @param list<string> $roles */
    private function creerUtilisateur(string $email, array $roles = []): Utilisateur
    {
        $utilisateur = (new Utilisateur())
            ->setPrenom('Test')
            ->setNom('Test')
            ->setEmail($email)
            ->setRoles($roles)
            ->setPassword('x');
        $this->em->persist($utilisateur);
        $this->em->flush();

        return $utilisateur;
    }

    private function creerEvenement(int $places): Evenement
    {
        $evenement = (new Evenement())
            ->setTitre('Concert test')
            ->setDescription('Une description suffisamment longue.')
            ->setDateEvenement(new \DateTimeImmutable('+10 days'))
            ->setLieu('Paris')
            ->setNbPlaces($places)
            ->setPrix('15.00')
            ->setCategorie($this->categorie);
        $this->em->persist($evenement);
        $this->em->flush();

        return $evenement;
    }
}
