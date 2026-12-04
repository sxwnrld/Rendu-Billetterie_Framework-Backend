<?php

namespace App\Controller\Admin;

use App\Entity\Evenement;
use App\Form\EvenementType;
use App\Repository\EvenementRepository;
use App\Service\AfficheUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Administration des événements : liste, ajout, modification, suppression.
 */
#[Route('/admin/evenement')]
#[IsGranted('ROLE_ADMIN')]
final class EvenementAdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AfficheUploader $afficheUploader,
    ) {
    }

    #[Route('', name: 'admin_evenement_index', methods: ['GET'])]
    public function index(EvenementRepository $evenementRepository): Response
    {
        return $this->render('admin/evenement/index.html.twig', [
            'evenements' => $evenementRepository->findTousParDate(),
        ]);
    }

    #[Route('/ajouter', name: 'admin_evenement_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->formulaire($request, new Evenement(), 'flash.evenement.cree');
    }

    #[Route('/{id}/modifier', name: 'admin_evenement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Evenement $evenement): Response
    {
        return $this->formulaire($request, $evenement, 'flash.evenement.modifie');
    }

    /**
     * Suppression protégée par un jeton CSRF.
     * L'affiche est supprimée du serveur par App\EventListener\AfficheListener (événement Doctrine).
     */
    #[Route('/{id}/supprimer', name: 'admin_evenement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Evenement $evenement): Response
    {
        if ($this->isCsrfTokenValid('supprimer'.$evenement->getId(), $request->getPayload()->getString('_token'))) {
            $this->entityManager->remove($evenement);
            $this->entityManager->flush();
            $this->addFlash('success', 'flash.evenement.supprime');
        } else {
            $this->addFlash('error', 'flash.csrf');
        }

        return $this->redirectToRoute('admin_evenement_index');
    }

    /**
     * Formulaire commun à l'ajout et à la modification.
     * Une nouvelle affiche remplace l'ancienne, qui est supprimée du serveur.
     */
    private function formulaire(Request $request, Evenement $evenement, string $messageSucces): Response
    {
        $formulaire = $this->createForm(EvenementType::class, $evenement);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted()) {
            if ($formulaire->isValid()) {
                /** @var UploadedFile|null $fichier */
                $fichier = $formulaire->get('affiche')->getData();
                if ($fichier) {
                    $ancienneAffiche = $evenement->getAffiche();
                    $evenement->setAffiche($this->afficheUploader->enregistrer($fichier));
                    $this->afficheUploader->supprimer($ancienneAffiche);
                }

                $this->entityManager->persist($evenement);
                $this->entityManager->flush();
                $this->addFlash('success', $messageSucces);

                return $this->redirectToRoute('app_evenement_show', ['id' => $evenement->getId()]);
            }

            $this->addFlash('error', 'flash.formulaire.erreur');
        }

        return $this->render('admin/evenement/form.html.twig', [
            'formulaire' => $formulaire,
            'evenement' => $evenement,
        ]);
    }
}
