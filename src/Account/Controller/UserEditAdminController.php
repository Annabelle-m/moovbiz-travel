<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Booking\Service\BookingApprovalPolicy;
use App\Account\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;

#[Route(path: '/admin/user')]
#[IsGranted(attribute: Role::ADMIN)]
final class UserEditAdminController extends AbstractController
{

    #[Route(path: '/{id}/edit', name: Routes::ADMIN_USER_EDIT, requirements: ['id' => '\d+'])]

    public function userEdit(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository
    ): Response {
        // ===================== LISTE DES ADMINS (pour le select) =====================
        $admins = array_filter(
            $userRepository->findAll(),
            static fn(User $u) => in_array(Role::ADMIN, $u->getRoles(), true)
        );

        // ===================== TRAITEMENT DU FORMULAIRE =====================
        if ($request->isMethod(method: 'POST')) {

            // E-mail must stay unique across accounts
            $newEmail = mb_strtolower(trim((string) $request->request->get('email')));
            $existing = $userRepository->findOneBy(['email' => $newEmail]);
            if ($existing && $existing->getId() !== $user->getId()) {
                $this->addFlash(FlashType::ERROR, 'Cette adresse e-mail est déjà associée à un compte.');
                return $this->redirectToRoute(Routes::ADMIN_USER_EDIT, ['id' => $user->getId()]);
            }

            // Identité
            $user->setLastName($request->request->get('lastName'));
            $user->setFirstName($request->request->get('firstName'));

            // Date de naissance
            $birthDate = $request->request->get('birthDate');
            if ($birthDate) {
                $user->setBirthDate(new \DateTime($birthDate));
            }

            // Contact
            $user->setEmail($newEmail);
            $user->setPhone($request->request->get('phone'));
            $user->setAddress($request->request->get('address'));
            $user->setZipCode($request->request->get('zipCode'));
            $user->setCity($request->request->get('city'));

            // Budget (ENTIER UNIQUEMENT) – only administrators can allocate it
            $user->setBudget((int) $request->request->get('budget'));

            // Booking rules: cap per trip, validation on every booking (default) or automatic threshold
            $capRaw = trim((string) $request->request->get('tripCap'));
            $tripCap = $capRaw !== '' ? (int) $capRaw : null;
            $requiresValidation = $request->request->has('requiresValidation');
            $thresholdRaw = trim((string) $request->request->get('autoValidationThreshold'));
            $threshold = $thresholdRaw !== '' ? (int) $thresholdRaw : null;

            $error = BookingApprovalPolicy::validateSettings($tripCap, $requiresValidation, $threshold);
            if ($error !== null) {
                $this->addFlash(FlashType::ERROR, $error);
                return $this->redirectToRoute(Routes::ADMIN_USER_EDIT, ['id' => $user->getId()]);
            }

            $user
                ->setTripCap($tripCap)
                ->setRequiresValidation($requiresValidation)
                ->setAutoValidationThreshold($requiresValidation ? null : $threshold);

            // Account status: only administrators reach this controller (ROLE_ADMIN),
            // and nobody can lock himself out by deactivating his own account.
            $wantsActive = $request->request->has('isActive');
            if (!$wantsActive && $user === $this->getUser()) {
                $this->addFlash(FlashType::ERROR, 'Vous ne pouvez pas désactiver votre propre compte.');
                return $this->redirectToRoute(Routes::ADMIN_USER_EDIT, ['id' => $user->getId()]);
            }
            $user->setIsActive($wantsActive);

            // ===================== RÉFÉRENT ADMIN =====================
            $referentId = $request->request->get('referentAdmin');

            if ($referentId) {
                $referent = $userRepository->find($referentId);
                $user->setReferentAdmin($referent);
            } else {
                $user->setReferentAdmin(null);
            }

            // ===================== SAUVEGARDE =====================
            $entityManager->flush();

            $this->addFlash(type: FlashType::SUCCESS, message: 'Profil a bien été mis à jour avec succès.');

            return $this->redirectToRoute(route: Routes::ADMIN_USER_SHOW, parameters: ['id' => $user->getId()]);
        }

        // ===================== AFFICHAGE =====================
        return $this->render(view: 'user/user_edit.html.twig', parameters: [
            'user' => $user,
            'admins' => $admins,
        ]);
    }
}