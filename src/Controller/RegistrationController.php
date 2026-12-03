<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Inscription des internautes.
 */
final class RegistrationController extends AbstractController
{
    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        Security $security,
    ): Response {
        // Un internaute déjà connecté n'a pas besoin de s'inscrire
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $utilisateur = new Utilisateur();
        $form = $this->createForm(RegistrationFormType::class, $utilisateur);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                // Hachage du mot de passe saisi avant l'enregistrement
                /** @var string $plainPassword */
                $plainPassword = $form->get('plainPassword')->getData();
                $utilisateur->setPassword($passwordHasher->hashPassword($utilisateur, $plainPassword));

                // La date d'inscription est renseignée par le callback PrePersist de l'entité
                $entityManager->persist($utilisateur);
                $entityManager->flush();

                $this->addFlash('success', 'flash.inscription.succes');

                // Connexion automatique après l'inscription
                return $security->login($utilisateur, 'form_login', 'main') ?? $this->redirectToRoute('app_home');
            }

            $this->addFlash('error', 'flash.formulaire.erreur');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
