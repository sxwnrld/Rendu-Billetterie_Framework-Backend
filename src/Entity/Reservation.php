<?php

namespace App\Entity;

use App\Repository\ReservationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Réservation de places pour un événement par un utilisateur.
 */
#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Utilisateur ayant réservé (attribué automatiquement, jamais saisi dans un formulaire) */
    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Utilisateur $utilisateur = null;

    /** Événement réservé */
    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Evenement $evenement = null;

    /** Nombre de places réservées */
    #[ORM\Column]
    #[Assert\NotNull(message: 'reservation.nb_places.not_null')]
    #[Assert\Positive(message: 'reservation.nb_places.positive')]
    private ?int $nbPlaces = null;

    /** Date de réservation, renseignée automatiquement */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateReservation = null;

    /** État : true = réservation valide, false = réservation annulée */
    #[ORM\Column(options: ['default' => true])]
    private bool $etat = true;

    /**
     * Événement Doctrine : renseigne la date de réservation juste avant la première insertion.
     */
    #[ORM\PrePersist]
    public function initialiserDateReservation(): void
    {
        if (null === $this->dateReservation) {
            $this->dateReservation = new \DateTimeImmutable();
        }
    }

    /**
     * Montant de la réservation : prix d'une place multiplié par le nombre de places.
     */
    public function getMontant(): float
    {
        return (float) $this->evenement?->getPrix() * (int) $this->nbPlaces;
    }

    /**
     * Une réservation est annulable si elle n'est pas déjà annulée et si l'événement n'est pas passé.
     */
    public function isAnnulable(): bool
    {
        return $this->etat && null !== $this->evenement && !$this->evenement->isPasse();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }

    public function getEvenement(): ?Evenement
    {
        return $this->evenement;
    }

    public function setEvenement(?Evenement $evenement): static
    {
        $this->evenement = $evenement;

        return $this;
    }

    public function getNbPlaces(): ?int
    {
        return $this->nbPlaces;
    }

    public function setNbPlaces(?int $nbPlaces): static
    {
        $this->nbPlaces = $nbPlaces;

        return $this;
    }

    public function getDateReservation(): ?\DateTimeImmutable
    {
        return $this->dateReservation;
    }

    public function isEtat(): bool
    {
        return $this->etat;
    }

    public function setEtat(bool $etat): static
    {
        $this->etat = $etat;

        return $this;
    }
}
