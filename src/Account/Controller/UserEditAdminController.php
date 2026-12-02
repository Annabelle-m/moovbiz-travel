<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Exception\InvalidUserDataException;
use App\Account\Service\UserManagementService;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/admin/user')]
#[IsGranted(attribute: Role::ADMIN)]
final class UserEditAdminController extends AbstractController
{
    #[Route(path: '/{id}/edit', name: Routes::ADMIN_USER_EDIT, requirements: ['id' => '\d+'])]
    public function userEdit(Request $request, User $user, UserManagementService $userManagement): Response
    {
        if ($request->isMethod('POST')) {
            /** @var User $actor */
            $actor = $this->getUser();

            try {
                $userManagement->update($user, $request->request->all(), $actor);
            } catch (InvalidUserDataException $e) {
                $this->addFlash(FlashType::ERROR, $e->getMessage());

                return $this->redirectToRoute(Routes::ADMIN_USER_EDIT, ['id' => $user->getId()]);
            }

            $this->addFlash(FlashType::SUCCESS, 'Profil a bien été mis à jour avec succès.');

            return $this->redirectToRoute(Routes::ADMIN_USER_SHOW, ['id' => $user->getId()]);
        }

        return $this->render('user/user_edit.html.twig', [
            'user' => $user,
            'admins' => $userManagement->admins(),
            'teams' => $userManagement->teamsOf($user->getCompany()),
        ]);
    }
}
