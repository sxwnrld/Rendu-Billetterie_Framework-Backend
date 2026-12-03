<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\EvenementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Page d'accueil : liste des événements à venir.
 */
final class HomeController extends AbstractController
{
    /**
     * Affiche les événements à venir, du plus proche au plus lointain.
     * Le paramètre ?categorie=ID permet de filtrer par catégorie.
     */
    #[Route('', name: 'app_home', methods: ['GET'])]
    public function index(
        EvenementRepository $evenementRepository,
        CategorieRepository $categorieRepository,
        #[MapQueryParameter] ?int $categorie = null,
    ): Response {
        // Catégorie sélectionnée (null si aucun filtre ou identifiant inconnu)
        $categorieSelectionnee = null !== $categorie ? $categorieRepository->find($categorie) : null;

        return $this->render('home/index.html.twig', [
            'evenements' => $evenementRepository->findAVenir($categorieSelectionnee),
            'categories' => $categorieRepository->findAllOrdered(),
            'categorie_selectionnee' => $categorieSelectionnee,
        ]);
    }
}
