<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Administration des catégories : liste, ajout, modification, suppression.
 */
#[Route('/admin/categorie')]
#[IsGranted('ROLE_ADMIN')]
final class CategorieAdminController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'admin_categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('admin/categorie/index.html.twig', [
            'categories' => $categorieRepository->findAllOrdered(),
        ]);
    }

    #[Route('/ajouter', name: 'admin_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        return $this->formulaire($request, new Categorie(), 'flash.categorie.creee');
    }

    #[Route('/{id}/modifier', name: 'admin_categorie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Categorie $categorie): Response
    {
        return $this->formulaire($request, $categorie, 'flash.categorie.modifiee');
    }

    /**
     * Suppression protégée par un jeton CSRF ; refusée si des événements utilisent la catégorie.
     */
    #[Route('/{id}/supprimer', name: 'admin_categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Categorie $categorie): Response
    {
        if (!$this->isCsrfTokenValid('supprimer'.$categorie->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'flash.csrf');
        } elseif (!$categorie->getEvenements()->isEmpty()) {
            $this->addFlash('error', 'flash.categorie.utilisee');
        } else {
            $this->entityManager->remove($categorie);
            $this->entityManager->flush();
            $this->addFlash('success', 'flash.categorie.supprimee');
        }

        return $this->redirectToRoute('admin_categorie_index');
    }

    /** Formulaire commun à l'ajout et à la modification */
    private function formulaire(Request $request, Categorie $categorie, string $messageSucces): Response
    {
        $formulaire = $this->createForm(CategorieType::class, $categorie);
        $formulaire->handleRequest($request);

        if ($formulaire->isSubmitted()) {
            if ($formulaire->isValid()) {
                $this->entityManager->persist($categorie);
                $this->entityManager->flush();
                $this->addFlash('success', $messageSucces);

                return $this->redirectToRoute('admin_categorie_index');
            }

            $this->addFlash('error', 'flash.formulaire.erreur');
        }

        return $this->render('admin/categorie/form.html.twig', [
            'formulaire' => $formulaire,
            'categorie' => $categorie,
        ]);
    }
}
