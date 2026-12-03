<?php

namespace App\Repository;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Accès aux données des réservations.
 *
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Réservations d'un utilisateur, de la plus récente à la plus ancienne,
     * avec leur événement chargé en une seule requête.
     *
     * @return Reservation[]
     */
    public function findByUtilisateur(Utilisateur $utilisateur): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('e')
            ->join('r.evenement', 'e')
            ->where('r.utilisateur = :utilisateur')
            ->setParameter('utilisateur', $utilisateur)
            ->orderBy('r.dateReservation', \SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Réservations d'un événement avec l'utilisateur associé, triées par nom.
     *
     * @return Reservation[]
     */
    public function findByEvenementAvecUtilisateur(Evenement $evenement): array
    {
        return $this->createQueryBuilder('r')
            ->addSelect('u')
            ->join('r.utilisateur', 'u')
            ->where('r.evenement = :evenement')
            ->setParameter('evenement', $evenement)
            ->orderBy('u.nom', \SortDirection::Ascending)
            ->addOrderBy('u.prenom', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }
}
