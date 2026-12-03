<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : catégories, événements, utilisateurs de chaque rôle et réservations.
 * Chargement : php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    /** Mot de passe commun à tous les comptes de démonstration */
    public const MOT_DE_PASSE = 'Password123';

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // --- Utilisateurs : un par rôle ---
        $utilisateur = $this->creerUtilisateur($manager, 'Dupont', 'Alice', 'user@billetterie.fr', []);
        $this->creerUtilisateur($manager, 'Martin', 'Bruno', 'admin@billetterie.fr', ['ROLE_ADMIN']);
        $this->creerUtilisateur($manager, 'Bernard', 'Chloé', 'superadmin@billetterie.fr', ['ROLE_SUPER_ADMIN']);

        // --- Catégories ---
        $categories = [];
        foreach (['Concert', 'Conférence', 'Spectacle', 'Atelier'] as $nom) {
            $categories[$nom] = (new Categorie())->setNom($nom);
            $manager->persist($categories[$nom]);
        }

        // --- Événements : [titre, catégorie, dans combien de jours, lieu, places, prix] ---
        $donnees = [
            ['Nuit du jazz', 'Concert', 3, 'Le Sunset, Paris', 120, '25.00'],
            ['Symphonie d’hiver', 'Concert', 15, 'Opéra de Lyon', 300, '45.00'],
            ['Introduction à Symfony', 'Conférence', 7, 'Campus numérique, Lille', 80, '0.00'],
            ['L’IA au quotidien', 'Conférence', 21, 'Palais des congrès, Nantes', 250, '15.00'],
            ['Le Malade imaginaire', 'Spectacle', 10, 'Théâtre municipal, Bordeaux', 2, '30.00'],
            ['Initiation à la poterie', 'Atelier', 5, 'Atelier Terre & Feu, Rennes', 12, '35.00'],
            ['Festival rock (édition passée)', 'Concert', -30, 'Parc des expositions, Toulouse', 500, '55.00'],
        ];

        $evenements = [];
        foreach ($donnees as [$titre, $categorie, $jours, $lieu, $places, $prix]) {
            $evenement = (new Evenement())
                ->setTitre($titre)
                ->setDescription(sprintf('%s : un événement à ne pas manquer. Réservez vite vos places pour profiter de ce moment unique.', $titre))
                ->setDateEvenement(new \DateTimeImmutable(sprintf('%+d days 20:00', $jours)))
                ->setLieu($lieu)
                ->setNbPlaces($places)
                ->setPrix($prix)
                ->setCategorie($categories[$categorie]);
            $manager->persist($evenement);
            $evenements[$titre] = $evenement;
        }

        // --- Réservations de l'utilisateur de démonstration ---
        // « Le Malade imaginaire » devient complet (2 places sur 2)
        $this->reserver($manager, $utilisateur, $evenements['Le Malade imaginaire'], 2, true);
        $this->reserver($manager, $utilisateur, $evenements['Nuit du jazz'], 3, true);
        // Une réservation annulée, qui ne compte pas dans les places réservées
        $this->reserver($manager, $utilisateur, $evenements['Initiation à la poterie'], 4, false);

        $manager->flush();
    }

    /**
     * @param list<string> $roles
     */
    private function creerUtilisateur(ObjectManager $manager, string $nom, string $prenom, string $email, array $roles): Utilisateur
    {
        $utilisateur = (new Utilisateur())
            ->setNom($nom)
            ->setPrenom($prenom)
            ->setEmail($email)
            ->setRoles($roles);
        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, self::MOT_DE_PASSE));
        $manager->persist($utilisateur);

        return $utilisateur;
    }

    private function reserver(ObjectManager $manager, Utilisateur $utilisateur, Evenement $evenement, int $places, bool $etat): void
    {
        $reservation = (new Reservation())
            ->setNbPlaces($places)
            ->setEtat($etat);
        $utilisateur->addReservation($reservation);
        $evenement->addReservation($reservation);
        $manager->persist($reservation);
    }
}
