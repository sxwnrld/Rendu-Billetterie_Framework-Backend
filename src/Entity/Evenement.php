<?php

namespace App\Entity;

use App\Repository\EvenementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Événement proposé à la réservation (concert, conférence, spectacle, atelier…).
 */
#[ORM\Entity(repositoryClass: EvenementRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Evenement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'evenement.titre.not_blank')]
    #[Assert\Length(min: 3, max: 150, minMessage: 'evenement.titre.min', maxMessage: 'evenement.titre.max')]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'evenement.description.not_blank')]
    #[Assert\Length(min: 10, minMessage: 'evenement.description.min')]
    private ?string $description = null;

    /** Date et heure de l'événement */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: 'evenement.date.not_null')]
    private ?\DateTimeImmutable $dateEvenement = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'evenement.lieu.not_blank')]
    #[Assert\Length(max: 150, maxMessage: 'evenement.lieu.max')]
    private ?string $lieu = null;

    /** Nombre total de places disponibles à la vente */
    #[ORM\Column]
    #[Assert\NotNull(message: 'evenement.nb_places.not_null')]
    #[Assert\Positive(message: 'evenement.nb_places.positive')]
    private ?int $nbPlaces = null;

    /** Prix d'une place, en euros (decimal pour éviter les erreurs d'arrondi) */
    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 2)]
    #[Assert\NotNull(message: 'evenement.prix.not_null')]
    #[Assert\PositiveOrZero(message: 'evenement.prix.positive_or_zero')]
    private ?string $prix = null;

    /** Nom du fichier de l'affiche, stocké dans le dossier d'upload */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $affiche = null;

    #[ORM\ManyToOne(inversedBy: 'evenements')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'evenement.categorie.not_null')]
    private ?Categorie $categorie = null;

    /** Date de création, renseignée automatiquement (absente des formulaires) */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateCreation = null;

    /**
     * Réservations de l'événement (supprimées avec lui).
     *
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'evenement', orphanRemoval: true)]
    #[ORM\OrderBy(['dateReservation' => \SortDirection::Descending])]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    /**
     * Événement Doctrine : renseigne la date de création juste avant la première insertion.
     */
    #[ORM\PrePersist]
    public function initialiserDateCreation(): void
    {
        if (null === $this->dateCreation) {
            $this->dateCreation = new \DateTimeImmutable();
        }
    }

    /**
     * Nombre de places déjà réservées (réservations non annulées uniquement).
     */
    public function getPlacesReservees(): int
    {
        $total = 0;
        foreach ($this->reservations as $reservation) {
            if ($reservation->isEtat()) {
                $total += $reservation->getNbPlaces();
            }
        }

        return $total;
    }

    /**
     * Nombre de places restantes : places de l'événement moins les places réservées.
     */
    public function getPlacesRestantes(): int
    {
        return max(0, (int) $this->nbPlaces - $this->getPlacesReservees());
    }

    /** Indique si l'événement est déjà passé */
    public function isPasse(): bool
    {
        return null !== $this->dateEvenement && $this->dateEvenement < new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDateEvenement(): ?\DateTimeImmutable
    {
        return $this->dateEvenement;
    }

    public function setDateEvenement(?\DateTimeImmutable $dateEvenement): static
    {
        $this->dateEvenement = $dateEvenement;

        return $this;
    }

    public function getLieu(): ?string
    {
        return $this->lieu;
    }

    public function setLieu(string $lieu): static
    {
        $this->lieu = $lieu;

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

    public function getPrix(): ?string
    {
        return $this->prix;
    }

    public function setPrix(?string $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getAffiche(): ?string
    {
        return $this->affiche;
    }

    public function setAffiche(?string $affiche): static
    {
        $this->affiche = $affiche;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function getDateCreation(): ?\DateTimeImmutable
    {
        return $this->dateCreation;
    }

    /**
     * @return Collection<int, Reservation>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservation $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setEvenement($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        $this->reservations->removeElement($reservation);

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->titre;
    }
}
