<?php

namespace App\EventListener;

use App\Entity\Evenement;
use App\Service\AfficheUploader;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

/**
 * Événement Doctrine (cycle de vie « postRemove ») : quand un événement est supprimé
 * de la base, son affiche est aussi supprimée du serveur.
 */
#[AsEntityListener(event: Events::postRemove, method: 'supprimerAffiche', entity: Evenement::class)]
final class AfficheListener
{
    public function __construct(private readonly AfficheUploader $afficheUploader)
    {
    }

    public function supprimerAffiche(Evenement $evenement): void
    {
        $this->afficheUploader->supprimer($evenement->getAffiche());
    }
}
