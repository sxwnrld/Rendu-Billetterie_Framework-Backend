<?php

namespace App\Controller;

use App\Entity\Evenement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages publiques liées aux événements.
 */
#[Route('/evenement')]
final class EvenementController extends AbstractController
{
    /**
     * Fiche d'un événement.
     * L'événement est récupéré automatiquement à partir de l'identifiant de l'URL
     * (conversion de paramètre / MapEntity) ; une 404 est levée s'il n'existe pas.
     */
    #[Route('/{id}', name: 'app_evenement_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Evenement $evenement): Response
    {
        return $this->render('evenement/show.html.twig', [
            'evenement' => $evenement,
            'places_restantes' => $evenement->getPlacesRestantes(),
        ]);
    }
}
