<?php

namespace App\Controller\User;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/admin/user')]
#[IsGranted(attribute: 'ROLE_ADMIN')]
final class UserAdminController extends AbstractController
{
    #[Route(path: '/', name: 'admin_user_index')]
    public function index(): Response
    {
        return $this->render(view: 'user/user_index.html.twig');
    }

    #[Route(path: '/list', name: 'admin_user_list', methods: ['GET'])]
    public function userList(UserRepository $userRepository): Response
    {
        return $this->render(view: 'user/user_list.html.twig', parameters: [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route(path: '/new', name: 'admin_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute(route: 'admin_user_index', parameters: [], status: Response::HTTP_SEE_OTHER);
        }

        return $this->render(view: 'user/user_new.html.twig', parameters: [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route(path: '/{id}', name: 'admin_user_show', methods: ['GET'])]
    public function show(User $user): Response
    {
        return $this->render(view: 'user/user_show.html.twig', parameters: [
            'user' => $user,
        ]);
    }

    #[Route(path: '/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute(route: 'admin_user_list', parameters: [], status: Response::HTTP_SEE_OTHER);
        }

        return $this->render(view: 'user/user_edit.html.twig', parameters: [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route(path: '/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
        }

        return $this->redirectToRoute(route: 'admin_user_list', parameters: [], status: Response::HTTP_SEE_OTHER);
    }
}
