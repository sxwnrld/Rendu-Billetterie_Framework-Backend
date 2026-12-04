<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Entity\Evenement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux données des événements.
 *
 * @extends ServiceEntityRepository<Evenement>
 */
class EvenementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Evenement::class);
    }

    /**
     * Événements à venir (date non passée), du plus proche au plus lointain,
     * éventuellement filtrés par catégorie.
     *
     * @return Evenement[]
     */
    public function findAVenir(?Categorie $categorie = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->addSelect('c')
            ->join('e.categorie', 'c')
            ->where('e.dateEvenement >= :maintenant')
            ->setParameter('maintenant', new \DateTimeImmutable())
            ->orderBy('e.dateEvenement', \SortDirection::Ascending);

        if (null !== $categorie) {
            $qb->andWhere('e.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Tous les événements (passés compris) avec leur catégorie, du plus récent au plus ancien.
     *
     * @return Evenement[]
     */
    public function findTousParDate(): array
    {
        return $this->createQueryBuilder('e')
            ->addSelect('c')
            ->join('e.categorie', 'c')
            ->orderBy('e.dateEvenement', \SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Requête personnalisée : événements complets, c'est-à-dire dont la somme
     * des places des réservations non annulées atteint le nombre de places.
     *
     * @return Evenement[]
     */
    public function findComplets(): array
    {
        return $this->createQueryBuilder('e')
            ->join('e.reservations', 'r', 'WITH', 'r.etat = true')
            ->groupBy('e.id')
            ->having('SUM(r.nbPlaces) >= e.nbPlaces')
            ->orderBy('e.dateEvenement', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }
}
