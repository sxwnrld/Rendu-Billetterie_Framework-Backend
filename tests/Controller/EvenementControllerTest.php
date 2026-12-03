<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Tests fonctionnels de la page d'accueil et de la fiche événement.
 */
class EvenementControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Categorie $concert;
    private Categorie $atelier;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Base propre avant chaque test
        foreach ([Reservation::class, Evenement::class, Categorie::class, Utilisateur::class] as $entite) {
            $this->em->createQuery('DELETE FROM '.$entite)->execute();
        }

        $this->concert = (new Categorie())->setNom('Concert');
        $this->atelier = (new Categorie())->setNom('Atelier');
        $this->em->persist($this->concert);
        $this->em->persist($this->atelier);
        $this->em->flush();
    }

    public function testAccueilAfficheLesEvenementsAVenirTriesParDate(): void
    {
        $this->creerEvenement('Lointain', '+20 days', $this->concert);
        $this->creerEvenement('Proche', '+2 days', $this->atelier);
        $this->creerEvenement('Passé', '-2 days', $this->concert);

        $crawler = $this->client->request('GET', '/fr/');

        self::assertResponseIsSuccessful();
        $titres = $crawler->filter('.card-title')->each(fn ($n) => trim($n->text()));
        self::assertSame(['Proche', 'Lointain'], $titres);
    }

    public function testAccueilFiltreParCategorie(): void
    {
        $this->creerEvenement('Concert rock', '+5 days', $this->concert);
        $this->creerEvenement('Atelier poterie', '+6 days', $this->atelier);

        $crawler = $this->client->request('GET', '/fr/?categorie='.$this->atelier->getId());

        $titres = $crawler->filter('.card-title')->each(fn ($n) => trim($n->text()));
        self::assertSame(['Atelier poterie'], $titres);
    }

    public function testFicheAfficheLesPlacesRestantesSansLesReservationsAnnulees(): void
    {
        $evenement = $this->creerEvenement('Concert rock', '+5 days', $this->concert, 10);
        $this->reserver($evenement, 9, true);
        $this->reserver($evenement, 5, false); // annulée : ne compte pas

        $this->client->request('GET', '/fr/evenement/'.$evenement->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Concert rock');
        self::assertSelectorTextContains('.badge.text-bg-success', '1 place restante');

        $this->client->request('GET', '/en/evenement/'.$evenement->getId());
        self::assertSelectorTextContains('.badge.text-bg-success', '1 seat left');
    }

    public function testFicheEvenementCompletEtInexistant(): void
    {
        $evenement = $this->creerEvenement('Complet', '+5 days', $this->concert, 3);
        $this->reserver($evenement, 3, true);

        $this->client->request('GET', '/fr/evenement/'.$evenement->getId());
        self::assertSelectorTextContains('.badge.text-bg-danger', 'Aucune place restante');

        $this->client->request('GET', '/fr/evenement/999999');
        self::assertResponseStatusCodeSame(404);
    }

    public function testRacineRedirigeVersLAccueilEnFrancais(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseRedirects('/fr/');
    }

    public function testChangementDeLangueConserveLaPageEtLeFiltre(): void
    {
        $this->creerEvenement('Atelier poterie', '+6 days', $this->atelier);

        $crawler = $this->client->request('GET', '/fr/?categorie='.$this->atelier->getId());
        self::assertSelectorTextContains('h1', 'Événements à venir');

        // Le lien « English » du menu pointe vers la même page, avec le même filtre
        $this->client->click($crawler->selectLink('English')->link());
        self::assertSelectorTextContains('h1', 'Upcoming events');
        self::assertSame('/en/', $this->client->getRequest()->getPathInfo());
        self::assertSame((string) $this->atelier->getId(), $this->client->getRequest()->query->get('categorie'));
    }

    private function creerEvenement(string $titre, string $quand, Categorie $categorie, int $places = 50): Evenement
    {
        $evenement = (new Evenement())
            ->setTitre($titre)
            ->setDescription('Une description suffisamment longue.')
            ->setDateEvenement(new \DateTimeImmutable($quand))
            ->setLieu('Paris')
            ->setNbPlaces($places)
            ->setPrix('15.00')
            ->setCategorie($categorie);
        $this->em->persist($evenement);
        $this->em->flush();

        return $evenement;
    }

    private function reserver(Evenement $evenement, int $places, bool $etat): void
    {
        $utilisateur = (new Utilisateur())
            ->setPrenom('Test')
            ->setNom('Test')
            ->setEmail(uniqid('u', true).'@example.com')
            ->setPassword('x');
        $reservation = (new Reservation())
            ->setNbPlaces($places)
            ->setEtat($etat);
        $utilisateur->addReservation($reservation);
        $evenement->addReservation($reservation);

        $this->em->persist($utilisateur);
        $this->em->persist($reservation);
        $this->em->flush();
    }
}
