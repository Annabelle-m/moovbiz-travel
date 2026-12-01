<?php

namespace App\Account\Controller;

use App\Account\Entity\User;
use App\Account\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Shared\Constant\Role;
use App\Shared\Constant\FlashType;
use App\Shared\Constant\Routes;
use App\Shared\Constant\Limit;

#[Route('/admin/user')]
#[IsGranted(Role::ADMIN)]
final class UserCreateAdminController extends AbstractController
{
    #[Route('/new', name: Routes::ADMIN_USER_NEW, methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher,
        MailerInterface $mailer
    ): Response {
        /* ===================== LISTE DES ADMINS (RÉFÉRENT) ===================== */
        $admins = array_filter(
            $userRepository->findAll(),
            static fn (User $u) => in_array(Role::ADMIN, $u->getRoles(), true)
        );

        /* ===================== TRAITEMENT DU FORMULAIRE ===================== */
        if ($request->isMethod('POST')) {

            /* ===================== VALIDATION ===================== */
            $lastName  = trim((string) $request->request->get('lastName'));
            $firstName = trim((string) $request->request->get('firstName'));
            $birthDate = $request->request->get('birthDate');
            $email     = mb_strtolower(trim((string) $request->request->get('email')));

            if (!$lastName || !$firstName || !$birthDate || !$email) {
                $this->addFlash(FlashType::ERROR, 'Tous les champs obligatoires doivent être renseignés.');
                return $this->redirectToRoute(Routes::ADMIN_USER_NEW);
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->addFlash(FlashType::ERROR, 'Adresse e-mail invalide.');
                return $this->redirectToRoute(Routes::ADMIN_USER_NEW);
            }

            // An e-mail address can only be linked to one account.
            if ($userRepository->findOneBy(['email' => $email])) {
                $this->addFlash(FlashType::ERROR, 'Cette adresse e-mail est déjà associée à un compte : l’invitation n’a pas été envoyée.');
                return $this->redirectToRoute(Routes::ADMIN_USER_NEW);
            }

            /* ===================== CRÉATION UTILISATEUR ===================== */
            $user = new User();

            $user
                ->setLastName($lastName)
                ->setFirstName($firstName)
                ->setEmail($email)
                ->setBirthDate(new \DateTime($birthDate))
                ->setIsActive($request->request->has('isActive'))
                ->setMustChangePassword(true);

            /* ===================== CONTACT ===================== */
            $phone = $request->request->get('phone');

            $user->setPhone(
                $phone !== null && $phone !== '' ? (int) $phone : null
            );

            $user->setAddress($request->request->get('address'));
            $user->setZipCode($request->request->get('zipCode'));
            $user->setCity($request->request->get('city'));

            /* ===================== BUDGET ===================== */
            $user->setBudget((int) $request->request->get('budget'));

            /* ===================== RÉFÉRENT ADMIN ===================== */
            $referentId = $request->request->get('referentAdmin');
            if ($referentId) {
                $referent = $userRepository->find($referentId);
                if ($referent && $referent->isAdmin()) {
                    $user->setReferentAdmin($referent);
                }
            }

            /* ===================== MOT DE PASSE ===================== */
            // The invited user chooses his own password through the link: until then
            // the account holds a random, never-disclosed password.
            $user->setPassword(
                $passwordHasher->hashPassword($user, bin2hex(random_bytes(Limit::RESET_TOKEN_BYTES)))
            );

            /* ===================== TOKEN RESET ===================== */
            $resetToken = bin2hex(random_bytes(Limit::RESET_TOKEN_BYTES));

            $user
                ->setResetToken($resetToken)
                ->setResetTokenExpiresAt(
                    (new \DateTime())->modify('+' . Limit::INVITATION_VALIDITY_HOURS . ' hours')
                );

            /* ===================== SAUVEGARDE ===================== */
            $entityManager->persist($user);
            $entityManager->flush();

            /* ===================== LIEN RESET ===================== */
            $resetUrl = $this->generateUrl(
                Routes::APP_RESET_PASSWORD,
                ['token' => $resetToken],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            /* ===================== EMAIL ===================== */
            $message = (new Email())
                ->from('noreply@moovbiz.com')
                ->to($user->getEmail())
                ->subject('Invitation à rejoindre MoovBiz Travel')
                ->html(
                    $this->renderView('emails/user_created.html.twig', [
                        'user' => $user,
                        'resetUrl' => $resetUrl,
                    ])
                );

            $mailer->send($message);

            /* ===================== FEEDBACK ===================== */
            $this->addFlash(
                FlashType::SUCCESS,
                'Invitation envoyée : le collaborateur va recevoir un lien pour définir son mot de passe.'
            );

            return $this->redirectToRoute(Routes::ADMIN_USER_LIST);
        }

        /* ===================== AFFICHAGE ===================== */
        return $this->render('user/user_new.html.twig', [
            'admins' => $admins,
        ]);
    }
}
