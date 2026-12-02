<?php

namespace App\Security\Service;

use App\Security\Entity\RefreshToken;
use App\Account\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Construit la réponse d'authentification :
 *  - access token (JWT, court) dans le corps JSON ;
 *  - refresh token dans un cookie HttpOnly / Secure / SameSite=Strict limité au chemin /api/auth
 *    (inaccessible au JavaScript, donc non volable par XSS),
 *    ou dans le corps si le client (app native, microservice) envoie l'en-tête "X-Refresh-Transport: body".
 */
final class AuthResponder
{
    public const COOKIE = 'moovbiz_refresh';
    public const COOKIE_PATH = '/api/auth';

    public function __construct(
        private JWTTokenManagerInterface $jwt,
        #[Autowire('%app.access_token_ttl%')] private int $accessTtl,
    ) {
    }

    public function create(User $user, string $refreshPlain, RefreshToken $refresh, Request $request): JsonResponse
    {
        $body = [
            'token_type' => 'Bearer',
            'access_token' => $this->jwt->create($user),
            'expires_in' => $this->accessTtl,
        ];

        $useBody = $request->headers->get('X-Refresh-Transport') === 'body';
        if ($useBody) {
            $body['refresh_token'] = $refreshPlain;
            $body['refresh_expires_at'] = $refresh->getExpiresAt()->format(DATE_ATOM);
        }

        $response = new JsonResponse($body);
        $response->headers->set('Cache-Control', 'no-store');
        $response->headers->set('Pragma', 'no-cache');

        if (!$useBody) {
            $response->headers->setCookie(Cookie::create(
                self::COOKIE,
                $refreshPlain,
                $refresh->getExpiresAt(),
                self::COOKIE_PATH,
                null,
                $request->isSecure(),
                true,
                false,
                Cookie::SAMESITE_STRICT,
            ));
        }

        return $response;
    }

    public function clearCookie(Response $response, Request $request): void
    {
        $response->headers->clearCookie(self::COOKIE, self::COOKIE_PATH, null, $request->isSecure(), true, Cookie::SAMESITE_STRICT);
    }
}
