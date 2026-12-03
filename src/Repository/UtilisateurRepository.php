<?php

namespace App\Repository;

use App\Entity\Utilisateur;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * Accès aux données des utilisateurs.
 *
 * @extends ServiceEntityRepository<Utilisateur>
 */
class UtilisateurRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Utilisateur::class);
    }

    /**
     * Rehache automatiquement le mot de passe lorsque l'algorithme évolue.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Utilisateur) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Requête personnalisée : utilisateurs inscrits aujourd'hui, du plus récent au plus ancien.
     *
     * @return Utilisateur[]
     */
    public function findInscritsAujourdhui(): array
    {
        $debut = new \DateTimeImmutable('today');
        $fin = $debut->modify('+1 day');

        return $this->createQueryBuilder('u')
            ->where('u.dateInscription >= :debut')
            ->andWhere('u.dateInscription < :fin')
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin)
            ->orderBy('u.dateInscription', \SortDirection::Descending)
            ->getQuery()
            ->getResult();
    }
}
