<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Form\RegisterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

final class RegisterController extends AbstractController
{
    #[Route('/register', name: Routes::APP_REGISTER)]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $em
    ): Response {
        $user = new User();

        $form = $this->createForm(RegisterType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Hasher le mot de passe
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            // Définir rôle par défaut et compte inactif
            $user->setRoles([Role::CONSULTANT]);
            $user->setIsActive(false);
            $user->setBudget(0);

            // ===== Ajouter l'admin référent par défaut (ID 52) =====
            $adminReferent = $em->getRepository(User::class)->find(52);
            if ($adminReferent) {
                $user->setReferentAdmin($adminReferent);
            }

            // Persister en base
            $em->persist($user);
            $em->flush();

            return $this->redirectToRoute(Routes::APP_LOGIN);
        }

        return $this->render('register/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}
