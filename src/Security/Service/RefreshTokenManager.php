<?php

namespace App\Security\Service;

use App\Security\Exception\InvalidRefreshTokenException;
use App\Security\Entity\RefreshToken;
use App\Account\Entity\User;
use App\Security\Repository\RefreshTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * Refresh tokens à ROTATION : chaque rafraîchissement consomme le token et en émet un nouveau.
 * Si un token déjà consommé est présenté de nouveau (vol probable), toute la "famille" est révoquée.
 */
final class RefreshTokenManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private RefreshTokenRepository $repo,
        #[Autowire('%app.refresh_token_ttl%')] private int $ttl,
        #[Autowire('%app.refresh_family_max_age%')] private int $familyMaxAge,
    ) {
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** @return array{0: string, 1: RefreshToken} [token en clair (à envoyer UNE fois), entité] */
    public function issue(User $user, ?Request $request = null, ?string $familyId = null, ?\DateTimeImmutable $familyStartedAt = null): array
    {
        $plain = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $now = new \DateTimeImmutable();

        $token = (new RefreshToken())
            ->setUser($user)
            ->setTokenHash(self::hash($plain))
            ->setFamilyId($familyId ?? bin2hex(random_bytes(16)))
            ->setFamilyStartedAt($familyStartedAt ?? $now)
            ->setCreatedAt($now)
            ->setExpiresAt($now->modify(sprintf('+%d seconds', $this->ttl)))
            ->setUserAgent($request ? (mb_substr((string) $request->headers->get('User-Agent', ''), 0, 255) ?: null) : null)
            ->setIp($request?->getClientIp());

        $this->em->persist($token);
        $this->em->flush();

        return [$plain, $token];
    }

    /**
     * @return array{0: User, 1: string, 2: RefreshToken} [utilisateur, nouveau token en clair, entité]
     *
     * @throws InvalidRefreshTokenException
     */
    public function rotate(string $plain, ?Request $request = null): array
    {
        $now = new \DateTimeImmutable();

        // Le résultat (ou le motif d'échec) est retourné, puis l'exception levée APRÈS le commit :
        // sinon la révocation de la famille serait annulée par le rollback.
        $result = $this->em->wrapInTransaction(function () use ($plain, $request, $now) {
            $token = $this->repo->findOneByHashForUpdate(self::hash($plain));
            if (!$token) {
                return 'unknown';
            }
            if ($token->isRevoked()) {
                return 'revoked';
            }
            if ($token->isUsed()) {
                $this->repo->revokeFamily($token->getFamilyId(), $now); // réutilisation => on coupe toute la famille
                return 'reuse';
            }

            $familyDeadline = $token->getFamilyStartedAt()->modify(sprintf('+%d seconds', $this->familyMaxAge));
            if ($token->isExpired($now) || $familyDeadline <= $now) {
                return 'expired';
            }

            $user = $token->getUser();
            if (!$user instanceof User || !$user->isActive() || $user->mustChangePassword()) {
                $this->repo->revokeFamily($token->getFamilyId(), $now);
                return 'user';
            }

            $token->markUsed($now);
            [$newPlain, $newToken] = $this->issue($user, $request, $token->getFamilyId(), $token->getFamilyStartedAt());

            return [$user, $newPlain, $newToken];
        });

        if (is_string($result)) {
            throw new InvalidRefreshTokenException($result);
        }

        return $result;
    }

    /** Déconnexion : révoque la famille du token présenté (idempotent, ne lève jamais). */
    public function revokeByPlain(string $plain): void
    {
        $token = $this->repo->findOneByHash(self::hash($plain));
        if ($token) {
            $this->repo->revokeFamily($token->getFamilyId(), new \DateTimeImmutable());
        }
    }

    /** À appeler au changement de mot de passe, à la désactivation ou pour « me déconnecter partout ». */
    public function revokeAllForUser(User $user): int
    {
        return $this->repo->revokeAllForUser($user, new \DateTimeImmutable());
    }
}
