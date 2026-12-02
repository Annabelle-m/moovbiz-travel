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
final class UserCreateAdminController extends AbstractController
{
    #[Route('/new', name: Routes::ADMIN_USER_NEW, methods: ['GET', 'POST'])]
    public function new(Request $request, UserManagementService $userManagement): Response
    {
        if ($request->isMethod('POST')) {
            try {
                /** @var User $inviter */
                $inviter = $this->getUser();
                $userManagement->invite($request->request->all(), $inviter);
            } catch (InvalidUserDataException $e) {
                $this->addFlash(FlashType::ERROR, $e->getMessage());

                return $this->redirectToRoute(Routes::ADMIN_USER_NEW);
            }

            $this->addFlash(FlashType::SUCCESS, 'Invitation envoyée : le collaborateur va recevoir un lien pour définir son mot de passe.');

            return $this->redirectToRoute(Routes::ADMIN_USER_LIST);
        }

        /** @var User $admin */
        $admin = $this->getUser();

        return $this->render('user/user_new.html.twig', [
            'admins' => $userManagement->admins(),
            'teams' => $userManagement->teamsOf($admin->getCompany()),
        ]);
    }
}
