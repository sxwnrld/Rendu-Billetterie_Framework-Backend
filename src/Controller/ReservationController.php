<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\Utilisateur;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Réservations de l'internaute connecté.
 */
#[Route('/mes-reservations')]
#[IsGranted('ROLE_USER')]
final class ReservationController extends AbstractController
{
    /** Liste des réservations, de la plus récente à la plus ancienne */
    #[Route('', name: 'app_mes_reservations', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservationRepository->findByUtilisateur($utilisateur),
        ]);
    }

    /**
     * Annulation d'une réservation (passage de l'état à false), protégée par un jeton CSRF.
     */
    #[Route('/{id}/annuler', name: 'app_reservation_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(
        Reservation $reservation,
        Request $request,
        EntityManagerInterface $entityManager,
        #[CurrentUser] Utilisateur $utilisateur,
    ): Response {
        // Seul l'auteur de la réservation peut l'annuler
        if ($reservation->getUtilisateur()?->getId() !== $utilisateur->getId()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('annuler'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'flash.csrf');
        } elseif (!$reservation->isAnnulable()) {
            $this->addFlash('error', 'flash.reservation.non_annulable');
        } else {
            $reservation->setEtat(false);
            $entityManager->flush();
            $this->addFlash('success', 'flash.reservation.annulee');
        }

        return $this->redirectToRoute('app_mes_reservations');
    }
}
