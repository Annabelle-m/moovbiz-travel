<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Exception\LastAdminException;
use App\Account\Service\AccountDeletionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use App\Shared\Constant\CsrfToken;

#[Route(path: '/profile')]
#[IsGranted(attribute: Role::CONSULTANT)]
class ProfileController extends AbstractController
{
    #[Route(path: '/', name: Routes::PROFILE)]
    public function index(): Response
    {
        $isAdmin = $this->isGranted(attribute: Role::ADMIN);
        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? Routes::ADMIN_DASHBOARD
            : Routes::CONSULTANT_DASHBOARD;

        return $this->render(view: 'profile/profile_index.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'user' => $this->getAuthenticatedUser(),

        ]);
    }

    #[Route(path: '/edit', name: Routes::PROFILE_EDIT)]
    public function edit(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $isAdmin = $this->isGranted(Role::ADMIN);

        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? Routes::ADMIN_DASHBOARD
            : Routes::CONSULTANT_DASHBOARD;

        /** @var User $user */
        $user = $this->getAuthenticatedUser();

        if ($request->isMethod('POST')) {

            // Valeurs AVANT modification
            $oldPhone = $user->getPhone();
            $oldAddress = $user->getAddress();
            $oldZipCode = $user->getZipCode();
            $oldCity = $user->getCity();

            // Nouvelles valeurs
            $user
                ->setPhone($request->request->get('phone'))
                ->setAddress($request->request->get('address'))
                ->setZipCode($request->request->get('zipCode'))
                ->setCity($request->request->get('city'));

            // Vérification des changements réels
            if (
                $oldPhone !== $user->getPhone() ||
                $oldAddress !== $user->getAddress() ||
                $oldZipCode !== $user->getZipCode() ||
                $oldCity !== $user->getCity()
            ) {
                $entityManager->flush();
                $this->addFlash(type: FlashType::SUCCESS, message: 'Profil a bien été mis à jour avec succès.');
            } else {
                $this->addFlash(type: FlashType::INFO, message: 'Aucune modification détectée.');
            }

            return $this->redirectToRoute(Routes::PROFILE);
        }

        return $this->render(view: 'profile/profile_edit.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'user' => $user,
        ]);
    }


    #[Route(path: '/delete', name: Routes::PROFILE_DELETE, methods: ['POST'])]
    public function delete(
        Request $request,
        AccountDeletionService $accountDeletion,
        UserPasswordHasherInterface $passwordHasher,
        TokenStorageInterface $tokenStorage
    ): Response {
        $user = $this->getAuthenticatedUser();

        if (!$this->isCsrfTokenValid(CsrfToken::DELETE_ACCOUNT, (string) $request->request->get(CsrfToken::FORM_FIELD))) {
            $this->addFlash(FlashType::ERROR, 'Jeton de sécurité invalide, veuillez réessayer.');

            return $this->redirectToRoute(Routes::PROFILE);
        }

        // Re-authentication: a stolen session must not be enough to erase an account.
        if (!$passwordHasher->isPasswordValid($user, (string) $request->request->get('password'))) {
            $this->addFlash(FlashType::ERROR, 'Mot de passe incorrect : le compte n’a pas été supprimé.');

            return $this->redirectToRoute(Routes::PROFILE);
        }

        try {
            $accountDeletion->delete($user);
        } catch (LastAdminException $e) {
            $this->addFlash(FlashType::ERROR, $e->getMessage());

            return $this->redirectToRoute(Routes::PROFILE);
        }

        $tokenStorage->setToken(null);
        $session = $request->getSession();
        $session->invalidate();
        $session->getFlashBag()->add(FlashType::SUCCESS, 'Votre compte a été supprimé. Vos données personnelles ont été effacées.');

        return $this->redirectToRoute(Routes::APP_HOME);
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
