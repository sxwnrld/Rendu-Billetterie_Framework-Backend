<?php

namespace App\Entity;

use App\Repository\CategorieRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Catégorie d'événement (concert, conférence, spectacle, atelier…).
 */
#[ORM\Entity(repositoryClass: CategorieRepository::class)]
#[UniqueEntity(fields: ['nom'], message: 'categorie.nom.unique')]
class Categorie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Nom de la catégorie, unique */
    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'categorie.nom.not_blank')]
    #[Assert\Length(min: 2, max: 100, minMessage: 'categorie.nom.min', maxMessage: 'categorie.nom.max')]
    private ?string $nom = null;

    /**
     * Événements rattachés à cette catégorie.
     *
     * @var Collection<int, Evenement>
     */
    #[ORM\OneToMany(targetEntity: Evenement::class, mappedBy: 'categorie')]
    private Collection $evenements;

    public function __construct()
    {
        $this->evenements = new ArrayCollection();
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

    /**
     * @return Collection<int, Evenement>
     */
    public function getEvenements(): Collection
    {
        return $this->evenements;
    }

    public function addEvenement(Evenement $evenement): static
    {
        if (!$this->evenements->contains($evenement)) {
            $this->evenements->add($evenement);
            $evenement->setCategorie($this);
        }

        return $this;
    }

    public function removeEvenement(Evenement $evenement): static
    {
        // La relation côté Evenement n'est pas nullable : on retire seulement de la collection
        $this->evenements->removeElement($evenement);

        return $this;
    }

    /** Permet d'afficher directement une catégorie dans Twig ou dans un formulaire */
    public function __toString(): string
    {
        return (string) $this->nom;
    }
}
