<?php

namespace App\Tests\Repository;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\EvenementRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Tests des requêtes personnalisées écrites dans les repositories.
 */
class RequetesPersonnaliseesTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private Categorie $categorie;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);

        // Base propre avant chaque test
        foreach ([Reservation::class, Evenement::class, Categorie::class, Utilisateur::class] as $entite) {
            $this->em->createQuery('DELETE FROM '.$entite)->execute();
        }

        $this->categorie = (new Categorie())->setNom('Concert');
        $this->em->persist($this->categorie);
        $this->em->flush();
    }

    public function testEvenementsCompletsIgnorentLesReservationsAnnulees(): void
    {
        $client = $this->creerUtilisateur('client@example.com');

        $complet = $this->creerEvenement('Complet', 4);
        $this->reserver($client, $complet, 4, true);

        // 3 places valides sur 4 : la réservation annulée ne compte pas
        $presqueComplet = $this->creerEvenement('Presque complet', 4);
        $this->reserver($client, $presqueComplet, 3, true);
        $this->reserver($client, $presqueComplet, 1, false);

        $this->creerEvenement('Sans réservation', 4);
        $this->em->flush();

        $titres = array_map(
            fn (Evenement $e) => $e->getTitre(),
            static::getContainer()->get(EvenementRepository::class)->findComplets(),
        );
        self::assertSame(['Complet'], $titres);
    }

    public function testInscritsAujourdhuiDuPlusRecentAuPlusAncien(): void
    {
        $this->creerUtilisateur('ancien@example.com', new \DateTimeImmutable('yesterday 12:00'));
        $this->creerUtilisateur('matin@example.com', new \DateTimeImmutable('today 00:00:01'));
        $this->creerUtilisateur('maintenant@example.com');
        $this->em->flush();

        $emails = array_map(
            fn (Utilisateur $u) => $u->getEmail(),
            static::getContainer()->get(UtilisateurRepository::class)->findInscritsAujourdhui(),
        );
        self::assertSame(['maintenant@example.com', 'matin@example.com'], $emails);
    }

    private function creerEvenement(string $titre, int $places): Evenement
    {
        $evenement = (new Evenement())
            ->setTitre($titre)
            ->setDescription('Une description suffisamment longue.')
            ->setDateEvenement(new \DateTimeImmutable('+10 days'))
            ->setLieu('Paris')
            ->setNbPlaces($places)
            ->setPrix('10.00')
            ->setCategorie($this->categorie);
        $this->em->persist($evenement);

        return $evenement;
    }

    /**
     * Crée un utilisateur ; une date d'inscription passée peut être forcée
     * (la date n'a pas de setter, elle est normalement remplie par le PrePersist).
     */
    private function creerUtilisateur(string $email, ?\DateTimeImmutable $inscription = null): Utilisateur
    {
        $utilisateur = (new Utilisateur())
            ->setPrenom('Test')
            ->setNom('Test')
            ->setEmail($email)
            ->setPassword('x');
        if (null !== $inscription) {
            (new \ReflectionProperty(Utilisateur::class, 'dateInscription'))->setValue($utilisateur, $inscription);
        }
        $this->em->persist($utilisateur);

        return $utilisateur;
    }

    private function reserver(Utilisateur $utilisateur, Evenement $evenement, int $places, bool $etat): void
    {
        $reservation = (new Reservation())
            ->setNbPlaces($places)
            ->setEtat($etat);
        $utilisateur->addReservation($reservation);
        $evenement->addReservation($reservation);
        $this->em->persist($reservation);
    }
}
