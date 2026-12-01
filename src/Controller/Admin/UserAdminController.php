<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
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
        return $this->render('user/user_index.html.twig');
    }

    #[Route(path: '/list', name: 'admin_user_list', methods: ['GET'])]
    public function userList(UserRepository $userRepository): Response
    {
        return $this->render('user/user_list.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route(path: '/email-exists', name: 'admin_user_email_exists', methods: ['GET'])]
    public function emailExists(Request $request, UserRepository $userRepository): JsonResponse
    {
        $email = mb_strtolower(trim((string) $request->query->get('email')));
        $excludeId = $request->query->getInt('exclude');

        $user = $email !== '' ? $userRepository->findOneBy(['email' => $email]) : null;

        return new JsonResponse(['exists' => $user !== null && $user->getId() !== $excludeId]);
    }

    #[Route(path: '/{id}', name: 'admin_user_show', requirements: ['id' => '\d+'])]
    public function show(User $user): Response
    {
        return $this->render('user/user_show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route(path: '/{id}/delete', name: 'admin_user_delete_form', requirements: ['id' => '\d+'])]

    public function deleteForm(User $user): Response
    {
        return $this->render(view: 'user/user_delete_form.html.twig', parameters: [
            'user' => $user,
        ]);
    }


    #[Route('/{id}/delete/confirm', name: 'admin_user_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager
    ): Response {
        if (
            $this->isCsrfTokenValid(
                'delete' . $user->getId(),
                $request->request->get('_token')
            )
        ) {
            $entityManager->remove($user);
            $entityManager->flush();

            $this->addFlash(type: 'success', message: 'Le profil a bien été supprimé avec succès.');
        }

        return $this->redirectToRoute(route: 'admin_user_list');
    }
}
