<?php

namespace App\Controller\Profile;

use App\Form\UserProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/profile')]
class ProfileController extends AbstractController
{
    /**
     * Affiche et modifie le profil utilisateur
     */
    #[Route('/profile', name: 'profile')]
    public function profile(Request $request, EntityManagerInterface $em): Response
    {
        // Récupère l'utilisateur connecté
        $user = $this->getUser();

        // Crée le formulaire lié à l'utilisateur
        $form = $this->createForm(UserProfileType::class, $user);
        $form->handleRequest($request);

        // Si le formulaire est soumis et valide
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($user);
            $em->flush();

            // Ajout du flash message
            $this->addFlash('success', 'Vos informations ont été mises à jour.');

            // Redirection pour éviter le resoumission du formulaire
            return $this->redirectToRoute('profile');
        }

        // Rend la page profil (lecture + édition)
        return $this->render('user/profile_index.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    #[Route('/edit', name: 'profile_edit')]
       public function edit(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Créer le formulaire avec les données actuelles
        $form = $this->createForm(UserProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Enregistrer les modifications dans la base de données
            $entityManager->persist($user);
            $entityManager->flush();

            // Ajouter un flash message
            $this->addFlash('success', 'Vos informations ont été mises à jour.');

            // Rediriger vers la page de lecture du profil
            return $this->redirectToRoute('profile');
        }

        return $this->render('user/profile_edit.html.twig', [
            'form' => $form->createView()
        ]);
    }
}
