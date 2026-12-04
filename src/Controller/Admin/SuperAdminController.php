<?php

namespace App\Controller\Admin;

use App\Entity\Evenement;
use App\Repository\EvenementRepository;
use App\Repository\ReservationRepository;
use App\Repository\UtilisateurRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Pages réservées au SUPER_ADMIN (requêtes personnalisées des repositories).
 */
#[Route('/super-admin')]
#[IsGranted('ROLE_SUPER_ADMIN')]
final class SuperAdminController extends AbstractController
{
    /** Événements complets (plus aucune place restante) */
    #[Route('/complets', name: 'super_admin_complets', methods: ['GET'])]
    public function complets(EvenementRepository $evenementRepository): Response
    {
        return $this->render('super_admin/complets.html.twig', [
            'evenements' => $evenementRepository->findComplets(),
        ]);
    }

    /** Réservations d'un événement avec le nom de l'utilisateur et le nombre de places */
    #[Route('/evenement/{id}/reservations', name: 'super_admin_reservations', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function reservations(Evenement $evenement, ReservationRepository $reservationRepository): Response
    {
        return $this->render('super_admin/reservations.html.twig', [
            'evenement' => $evenement,
            'reservations' => $reservationRepository->findByEvenementAvecUtilisateur($evenement),
        ]);
    }

    /** Utilisateurs inscrits aujourd'hui, du plus récent au plus ancien */
    #[Route('/inscrits-aujourdhui', name: 'super_admin_inscrits', methods: ['GET'])]
    public function inscrits(UtilisateurRepository $utilisateurRepository): Response
    {
        return $this->render('super_admin/inscrits.html.twig', [
            'utilisateurs' => $utilisateurRepository->findInscritsAujourdhui(),
        ]);
    }
}
