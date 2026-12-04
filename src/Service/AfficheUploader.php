<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Enregistre et supprime les affiches des événements.
 * Le dossier est défini par le paramètre « affiches_directory » de services.yaml.
 */
final class AfficheUploader
{
    public function __construct(
        #[Autowire('%affiches_directory%')] private readonly string $dossier,
        private readonly SluggerInterface $slugger,
    ) {
    }

    /**
     * Déplace le fichier envoyé dans le dossier des affiches sous un nom unique
     * (nom d'origine nettoyé + identifiant unique) et retourne ce nom.
     */
    public function enregistrer(UploadedFile $fichier): string
    {
        $nomOrigine = pathinfo($fichier->getClientOriginalName(), \PATHINFO_FILENAME);
        $nom = sprintf('%s-%s.%s', $this->slugger->slug($nomOrigine)->lower(), uniqid(), $fichier->guessExtension() ?? 'bin');
        $fichier->move($this->dossier, $nom);

        return $nom;
    }

    /** Supprime une affiche du serveur, si elle existe */
    public function supprimer(?string $nom): void
    {
        if (null === $nom || '' === $nom) {
            return;
        }

        $chemin = $this->dossier.'/'.basename($nom);
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}
