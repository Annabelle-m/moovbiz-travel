<?php

namespace App\Controller\Profile;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route(path: '/profile')]
#[IsGranted(attribute: 'ROLE_CONSULTANT')]
class ProfileController extends AbstractController
{
    #[Route(path: '/', name: 'profile')]
    public function index(): Response
    {
        $isAdmin = $this->isGranted(attribute: 'ROLE_ADMIN');
        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? 'admin_dashboard'
            : 'consultant_dashboard';

        return $this->render(view: 'profile/profile_index.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'user' => $this->getAuthenticatedUser(),

        ]);
    }

    #[Route(path: '/edit', name: 'profile_edit')]
    public function edit(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        $isAdmin = $this->isGranted('ROLE_ADMIN');

        $layout = $isAdmin
            ? 'dashboard/admin/dashboard_layout.html.twig'
            : 'dashboard/consultant/dashboard_layout.html.twig';

        $dashboardRoute = $isAdmin
            ? 'admin_dashboard'
            : 'consultant_dashboard';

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
                $this->addFlash(type: 'success', message: 'Profil a bien été mis à jour avec succès.');
            } else {
                $this->addFlash(type: 'info', message: 'Aucune modification détectée.');
            }

            return $this->redirectToRoute('profile');
        }

        return $this->render(view: 'profile/profile_edit.html.twig', parameters: [
            'layout' => $layout,
            'dashboard_route' => $dashboardRoute,
            'user' => $user,
        ]);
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
