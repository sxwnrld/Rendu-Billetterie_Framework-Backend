<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Form\ReservationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Pages publiques liées aux événements.
 */
#[Route('/evenement')]
final class EvenementController extends AbstractController
{
    /**
     * Fiche d'un événement et formulaire de réservation.
     * L'événement est récupéré automatiquement à partir de l'identifiant de l'URL
     * (conversion de paramètre / MapEntity) ; une 404 est levée s'il n'existe pas.
     */
    #[Route('/{id}', name: 'app_evenement_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(
        Evenement $evenement,
        Request $request,
        EntityManagerInterface $entityManager,
        #[CurrentUser] ?Utilisateur $utilisateur,
    ): Response {
        $placesRestantes = $evenement->getPlacesRestantes();
        $formulaire = null;

        // Réservation possible : internaute connecté, événement à venir et non complet
        if (null !== $utilisateur && !$evenement->isPasse() && $placesRestantes > 0) {
            $reservation = new Reservation();
            $formulaire = $this->createForm(ReservationType::class, $reservation, ['places_restantes' => $placesRestantes]);
            $formulaire->handleRequest($request);

            if ($formulaire->isSubmitted()) {
                if ($formulaire->isValid()) {
                    // L'utilisateur connecté et l'événement sont attribués automatiquement
                    $reservation->setUtilisateur($utilisateur)->setEvenement($evenement);
                    $entityManager->persist($reservation);
                    $entityManager->flush();

                    $this->addFlash('success', 'flash.reservation.succes');

                    return $this->redirectToRoute('app_mes_reservations');
                }

                $this->addFlash('error', 'flash.formulaire.erreur');
            }
        }

        return $this->render('evenement/show.html.twig', [
            'evenement' => $evenement,
            'places_restantes' => $placesRestantes,
            'formulaire_reservation' => $formulaire,
        ]);
    }
}
