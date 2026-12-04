<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Espace « Mon compte » de l'internaute connecté.
 */
#[IsGranted('ROLE_USER')]
final class CompteController extends AbstractController
{
    /** Modification du profil (nom, prénom, email) */
    #[Route('/mon-compte', name: 'app_mon_compte', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        #[CurrentUser] Utilisateur $utilisateur,
    ): Response {
        $formulaire = $this->createForm(ProfilType::class, $utilisateur);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted()) {
            if ($formulaire->isValid()) {
                $entityManager->flush();
                $this->addFlash('success', 'flash.compte.succes');

                return $this->redirectToRoute('app_mon_compte');
            }

            // Données invalides : l'utilisateur de la session retrouve ses valeurs enregistrées
            // (sinon un email invalide resterait en session et déconnecterait l'internaute)
            $entityManager->refresh($utilisateur);
            $this->addFlash('error', 'flash.formulaire.erreur');
        }

        return $this->render('compte/index.html.twig', [
            'formulaire' => $formulaire,
        ]);
    }
}
