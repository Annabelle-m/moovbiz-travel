<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Exception\LastAdminException;
use App\Account\Service\AccountDeletionService;
use App\Account\Service\ProfileService;
use App\Shared\Constant\TravelPreference;
use App\Shared\Service\LayoutResolver;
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
    private const FIELD_PASSWORD = 'password';

    #[Route(path: '/', name: Routes::PROFILE)]
    public function index(LayoutResolver $layoutResolver): Response
    {
        return $this->render('profile/profile_index.html.twig', $layoutResolver->viewContext() + [
            'user' => $this->getAuthenticatedUser(),
        ]);
    }

    #[Route(path: '/edit', name: Routes::PROFILE_EDIT)]
    public function edit(Request $request, ProfileService $profile, LayoutResolver $layoutResolver): Response
    {
        $user = $this->getAuthenticatedUser();

        if ($request->isMethod('POST')) {
            if ($profile->updateContact($user, $request->request->all())) {
                $this->addFlash(FlashType::SUCCESS, 'Profil a bien été mis à jour avec succès.');
            } else {
                $this->addFlash(FlashType::INFO, 'Aucune modification détectée.');
            }

            return $this->redirectToRoute(Routes::PROFILE);
        }

        return $this->render('profile/profile_edit.html.twig', $layoutResolver->viewContext() + [
            'user' => $user,
            'airports' => TravelPreference::AIRPORTS,
            'cabins' => TravelPreference::CABINS,
        ]);
    }

    #[Route(path: '/preferences', name: Routes::PROFILE_PREFERENCES, methods: ['POST'])]
    public function preferences(Request $request, ProfileService $profile): Response
    {
        $profile->updatePreferences($this->getAuthenticatedUser(), $request->request->all());
        $this->addFlash(FlashType::SUCCESS, 'Vos préférences de voyage ont été enregistrées.');

        return $this->redirectToRoute(Routes::PROFILE);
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
        if (!$passwordHasher->isPasswordValid($user, (string) $request->request->get(self::FIELD_PASSWORD))) {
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
