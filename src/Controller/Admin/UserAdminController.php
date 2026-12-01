<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Exception\LastAdminException;
use App\Service\AccountDeletionService;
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
        return $this->render('user/user_index.html.twig');
    }

    #[Route(path: '/list', name: 'admin_user_list', methods: ['GET'])]
    public function userList(UserRepository $userRepository): Response
    {
        return $this->render('user/user_list.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route(path: '/new', name: 'admin_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository
    ): Response {
        // ===================== LISTE DES ADMINS (pour le select) =====================
        $admins = array_filter(
            $userRepository->findAll(),
            static fn(User $u) => in_array('ROLE_ADMIN', $u->getRoles(), true)
        );

        // ===================== TRAITEMENT DU FORMULAIRE =====================
        if ($request->isMethod('POST')) {

            $user = new User();

            // Champs obligatoires
            $user
                ->setLastName($request->request->get('lastName'))
                ->setFirstName($request->request->get('firstName'))
                ->setEmail($request->request->get('email'))
                ->setBirthDate(new \DateTime($request->request->get('birthDate')))
                ->setIsActive(true);

            // Référent admin (optionnel)
            $referentId = $request->request->get('referentAdmin');
            if ($referentId) {
                $referent = $userRepository->find($referentId);
                $user->setReferentAdmin($referent);
            }

            // Sauvegarde
            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash(type: 'success', message: 'Profil créé avec succès.');

            return $this->redirectToRoute('admin_user_list');
        }

        // ===================== AFFICHAGE =====================
        return $this->render(view: 'user/user_new.html.twig', parameters: [
            'admins' => $admins,
        ]);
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
        AccountDeletionService $accountDeletion
    ): Response {
        if (!$this->isCsrfTokenValid('delete' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash(type: 'error', message: 'Jeton de sécurité invalide, veuillez réessayer.');

            return $this->redirectToRoute(route: 'admin_user_list');
        }

        try {
            $accountDeletion->delete($user);
            $this->addFlash(type: 'success', message: 'Le compte a bien été supprimé : ses données personnelles sont effacées et ses réservations à venir annulées.');
        } catch (LastAdminException $e) {
            $this->addFlash(type: 'error', message: $e->getMessage());

            return $this->redirectToRoute(route: 'admin_user_show', parameters: ['id' => $user->getId()]);
        }

        return $this->redirectToRoute(route: 'admin_user_list');
    }
}
