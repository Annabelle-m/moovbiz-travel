<?php

namespace App\Security\Controller\Api;

use App\Account\Entity\User;
use App\Security\Service\AuthResponder;
use App\Security\Exception\InvalidRefreshTokenException;
use App\Security\Service\RefreshTokenManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api')]
final class AuthController extends AbstractController
{
    public function __construct(
        private RefreshTokenManager $refreshTokens,
        private AuthResponder $responder,
    ) {
    }

    /** POST /api/auth/refresh : échange un refresh token valide contre un nouvel access token (+ nouveau refresh token). */
    #[Route('/auth/refresh', name: 'api_auth_refresh', methods: ['POST'])]
    public function refresh(Request $request): JsonResponse
    {
        [$plain, $fromCookie] = $this->extractRefreshToken($request);

        // Défense CSRF supplémentaire pour le cookie : cet en-tête force un contrôle CORS côté navigateur.
        if ($fromCookie && $request->headers->get('X-Requested-With') !== 'XMLHttpRequest') {
            return new JsonResponse(['error' => 'csrf_header_missing'], Response::HTTP_FORBIDDEN);
        }

        if ($plain === null) {
            return new JsonResponse(['error' => 'refresh_token_missing'], Response::HTTP_UNAUTHORIZED);
        }

        try {
            [$user, $newPlain, $newToken] = $this->refreshTokens->rotate($plain, $request);
        } catch (InvalidRefreshTokenException) {
            // Message volontairement unique : on ne dit jamais pourquoi (inconnu, expiré, rejoué...).
            $response = new JsonResponse(['error' => 'invalid_refresh_token'], Response::HTTP_UNAUTHORIZED);
            $this->responder->clearCookie($response, $request);

            return $response;
        }

        return $this->responder->create($user, $newPlain, $newToken, $request);
    }

    /** POST /api/auth/logout : révoque la session (la famille du refresh token) et supprime le cookie. */
    #[Route('/auth/logout', name: 'api_auth_logout', methods: ['POST'])]
    public function logout(Request $request): Response
    {
        [$plain] = $this->extractRefreshToken($request);
        if ($plain !== null) {
            $this->refreshTokens->revokeByPlain($plain);
        }

        $response = new Response(null, Response::HTTP_NO_CONTENT);
        $this->responder->clearCookie($response, $request);

        return $response;
    }

    /** POST /api/auth/logout-all : déconnecte tous les appareils de l'utilisateur connecté. */
    #[Route('/auth/logout-all', name: 'api_auth_logout_all', methods: ['POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function logoutAll(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $this->refreshTokens->revokeAllForUser($user);

        $response = new Response(null, Response::HTTP_NO_CONTENT);
        $this->responder->clearCookie($response, $request);

        return $response;
    }

    /** GET /api/me : exemple de route protégée par l'access token. */
    #[Route('/me', name: 'api_me', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        return new JsonResponse([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'roles' => $user->getRoles(),
            'budget' => $user->getBudget(), // lecture seule : seul un admin peut l'attribuer
        ]);
    }

    /** @return array{0: ?string, 1: bool} [token, vient du cookie ?] */
    private function extractRefreshToken(Request $request): array
    {
        $cookie = $request->cookies->get(AuthResponder::COOKIE);
        if (is_string($cookie) && $cookie !== '') {
            return [$cookie, true];
        }

        $data = json_decode($request->getContent() ?: '{}', true);
        $body = is_array($data) ? ($data['refresh_token'] ?? null) : null;

        return [is_string($body) && $body !== '' ? $body : null, false];
    }
}
