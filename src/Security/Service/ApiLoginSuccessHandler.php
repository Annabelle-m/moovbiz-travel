<?php

namespace App\Security\Service;

use App\Account\Entity\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/** Appelé par le json_login du firewall "api_login" après un mot de passe valide. */
final class ApiLoginSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private RefreshTokenManager $refreshTokens,
        private AuthResponder $responder,
    ) {
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Utilisateur inattendu.');
        }

        [$plain, $refresh] = $this->refreshTokens->issue($user, $request);

        return $this->responder->create($user, $plain, $refresh, $request);
    }
}
