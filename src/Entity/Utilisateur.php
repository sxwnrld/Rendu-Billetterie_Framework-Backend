<?php

namespace App\Entity;

use App\Repository\UtilisateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Internaute inscrit sur la plateforme.
 * Sert aussi d'utilisateur pour le composant Security (connexion par email).
 */
#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['email'], message: 'utilisateur.email.unique')]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'utilisateur.nom.not_blank')]
    #[Assert\Length(max: 100, maxMessage: 'utilisateur.nom.max')]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'utilisateur.prenom.not_blank')]
    #[Assert\Length(max: 100, maxMessage: 'utilisateur.prenom.max')]
    private ?string $prenom = null;

    /** Email, utilisé comme identifiant de connexion */
    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: 'utilisateur.email.not_blank')]
    #[Assert\Email(message: 'utilisateur.email.invalid')]
    #[Assert\Length(max: 180, maxMessage: 'utilisateur.email.max')]
    private ?string $email = null;

    /**
     * Rôles de l'utilisateur (ROLE_USER est toujours ajouté).
     *
     * @var list<string>
     */
    #[ORM\Column]
    private array $roles = [];

    /** Mot de passe haché */
    #[ORM\Column]
    private ?string $password = null;

    /** Date d'inscription, renseignée automatiquement à la création (absente des formulaires) */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateInscription = null;

    /**
     * Réservations effectuées par l'utilisateur.
     *
     * @var Collection<int, Reservation>
     */
    #[ORM\OneToMany(targetEntity: Reservation::class, mappedBy: 'utilisateur', orphanRemoval: true)]
    #[ORM\OrderBy(['dateReservation' => \SortDirection::Descending])]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }

    /**
     * Événement Doctrine : renseigne la date d'inscription juste avant la première insertion.
     */
    #[ORM\PrePersist]
    public function initialiserDateInscription(): void
    {
        if (null === $this->dateInscription) {
            $this->dateInscription = new \DateTimeImmutable();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Identifiant unique de l'utilisateur pour le composant Security (son email).
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // Chaque utilisateur possède au minimum ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Empêche la session de contenir le vrai hash du mot de passe.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', (string) $this->password);

        return $data;
    }

    /**
     * Méthode dépréciée depuis Symfony 7.3, conservée car l'interface l'exige encore.
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
    }

    public function getDateInscription(): ?\DateTimeImmutable
    {
        return $this->dateInscription;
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
            $reservation->setUtilisateur($this);
        }

        return $this;
    }

    public function removeReservation(Reservation $reservation): static
    {
        $this->reservations->removeElement($reservation);

        return $this;
    }

    /** Nom complet affiché dans les vues */
    public function getNomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }
}
