<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Service\BookingApprovalPolicy;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route(path: '/admin/user')]
#[IsGranted(attribute: 'ROLE_ADMIN')]
final class UserEditAdminController extends AbstractController
{

    #[Route(path: '/{id}/edit', name: 'admin_user_edit', requirements: ['id' => '\d+'])]

    public function userEdit(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository
    ): Response {
        // ===================== LISTE DES ADMINS (pour le select) =====================
        $admins = array_filter(
            $userRepository->findAll(),
            static fn(User $u) => in_array('ROLE_ADMIN', $u->getRoles(), true)
        );

        // ===================== TRAITEMENT DU FORMULAIRE =====================
        if ($request->isMethod(method: 'POST')) {

            // Identité
            $user->setLastName($request->request->get('lastName'));
            $user->setFirstName($request->request->get('firstName'));

            // Date de naissance
            $birthDate = $request->request->get('birthDate');
            if ($birthDate) {
                $user->setBirthDate(new \DateTime($birthDate));
            }

            // Contact
            $user->setEmail($request->request->get('email'));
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
                $this->addFlash('error', $error);
                return $this->redirectToRoute('admin_user_edit', ['id' => $user->getId()]);
            }

            $user
                ->setTripCap($tripCap)
                ->setRequiresValidation($requiresValidation)
                ->setAutoValidationThreshold($requiresValidation ? null : $threshold);

            // Actif
            $user->setIsActive($request->request->has('isActive'));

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

            $this->addFlash(type: 'success', message: 'Profil a bien été mis à jour avec succès.');

            return $this->redirectToRoute(route: 'admin_user_show', parameters: ['id' => $user->getId()]);
        }

        // ===================== AFFICHAGE =====================
        return $this->render(view: 'user/user_edit.html.twig', parameters: [
            'user' => $user,
            'admins' => $admins,
        ]);
    }
}