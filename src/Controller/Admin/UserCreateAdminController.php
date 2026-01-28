<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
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

#[Route('/admin/user')]
#[IsGranted('ROLE_ADMIN')]
final class UserCreateAdminController extends AbstractController
{
    #[Route('/new', name: 'admin_user_new', methods: ['GET', 'POST'])]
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
            static fn (User $u) => in_array('ROLE_ADMIN', $u->getRoles(), true)
        );

        /* ===================== TRAITEMENT DU FORMULAIRE ===================== */
        if ($request->isMethod('POST')) {

            /* ===================== VALIDATION ===================== */
            $lastName  = trim((string) $request->request->get('lastName'));
            $firstName = trim((string) $request->request->get('firstName'));
            $birthDate = $request->request->get('birthDate');
            $email     = trim((string) $request->request->get('email'));
            $password  = $request->request->get('password');

            if (!$lastName || !$firstName || !$birthDate || !$email) {
                $this->addFlash('error', 'Tous les champs obligatoires doivent être renseignés.');
                return $this->redirectToRoute('admin_user_new');
            }

            if (!$password) {
                $this->addFlash('error', 'Veuillez générer un mot de passe temporaire.');
                return $this->redirectToRoute('admin_user_new');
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
            $user->setPassword(
                $passwordHasher->hashPassword($user, $password)
            );

            /* ===================== TOKEN RESET ===================== */
            $resetToken = bin2hex(random_bytes(32));

            $user
                ->setResetToken($resetToken)
                ->setResetTokenExpiresAt(
                    (new \DateTime())->modify('+24 hours')
                );

            /* ===================== SAUVEGARDE ===================== */
            $entityManager->persist($user);
            $entityManager->flush();

            /* ===================== LIEN RESET ===================== */
            $resetUrl = $this->generateUrl(
                'app_reset_password',
                ['token' => $resetToken],
                UrlGeneratorInterface::ABSOLUTE_URL
            );

            /* ===================== EMAIL ===================== */
            $message = (new Email())
                ->from('noreply@moovbiz.com')
                ->to($user->getEmail())
                ->subject('Votre compte a été créé')
                ->html(
                    $this->renderView('emails/user_created.html.twig', [
                        'user' => $user,
                        'temporaryPassword' => $password,
                        'resetUrl' => $resetUrl,
                    ])
                );

            $mailer->send($message);

            /* ===================== FEEDBACK ===================== */
            $this->addFlash(
                'success',
                'Profil créé avec succès. Un email avec les instructions a été envoyé.'
            );

            return $this->redirectToRoute('admin_user_list');
        }

        /* ===================== AFFICHAGE ===================== */
        return $this->render('user/user_new.html.twig', [
            'admins' => $admins,
        ]);
    }
}
