<?php

namespace App\Security\Service;

use App\Account\Repository\UserRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use App\Shared\Constant\Role;
use App\Shared\Constant\Routes;

class AppCustomAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = Routes::APP_LOGIN;

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private UserRepository $userRepository
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $email = $request->request->get('email', '');
        $password = $request->request->get('password', '');
        $csrfToken = $request->request->get('_csrf_token');

        // Stocke le dernier email dans la session
        $request->getSession()->set('LAST_USERNAME', $email);

        // Création du Passport avec UserBadge et appelle pour vérifier le compte de l'utilisateur
        return new Passport(
            new UserBadge($email, function($userIdentifier) {
                $user = $this->userRepository->findOneBy(['email' => $userIdentifier]);

                if (!$user) {
                    throw new CustomUserMessageAuthenticationException('Utilisateur introuvable.');
                }

                if (!$user->isActive()) {
                    throw new CustomUserMessageAuthenticationException(
                        'Votre compte est en attente de validation par l’administrateur.'
                    );
                }

                return $user;
            }),
            new PasswordCredentials($password),
            [
                new CsrfTokenBadge('authenticate', $csrfToken),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        // Redirection vers la page demandée avant login si existante
        if ($targetPath = $this->getTargetPath($request->getSession(), $firewallName)) {
            return new RedirectResponse($targetPath);
        }

        $user = $token->getUser();
        $roles = $user->getRoles();

        // Redirection dynamique selon le rôle
        if (in_array(Role::ADMIN, $roles, true)) {
            return new RedirectResponse($this->urlGenerator->generate(Routes::ADMIN_DASHBOARD));
        }
        if (in_array(Role::TRAVELER, $roles, true)) {
            return new RedirectResponse($this->urlGenerator->generate('traveller_dashboard'));
        }
        if (in_array(Role::CONSULTANT, $roles, true)) {
            return new RedirectResponse($this->urlGenerator->generate('consultant_dashboard'));
        }

        // Par défaut, redirection vers la home page pour ROLE_USER ou autres
        return new RedirectResponse($this->urlGenerator->generate(Routes::APP_HOME));
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
