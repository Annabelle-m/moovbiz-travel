<?php

namespace App\Security\Entity;

use App\Account\Entity\User;
use App\Security\Repository\RefreshTokenRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Refresh token opaque, stocké HACHÉ (SHA-256) : une fuite de la base ne permet pas de les rejouer.
 * Tous les tokens issus d'une même connexion partagent un "family_id" (rotation + détection de réutilisation).
 */
#[ORM\Entity(repositoryClass: RefreshTokenRepository::class)]
#[ORM\Table(name: 'refresh_token')]
#[ORM\Index(name: 'idx_refresh_family', columns: ['family_id'])]
#[ORM\Index(name: 'idx_refresh_expires', columns: ['expires_at'])]
class RefreshToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 64, unique: true)]
    private string $tokenHash = '';

    #[ORM\Column(length: 32)]
    private string $familyId = '';

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $familyStartedAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $usedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $revokedAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $userAgent = null;

    #[ORM\Column(length: 45, nullable: true)]
    private ?string $ip = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->familyStartedAt = $now;
        $this->expiresAt = $now;
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(User $user): self { $this->user = $user; return $this; }
    public function getTokenHash(): string { return $this->tokenHash; }
    public function setTokenHash(string $hash): self { $this->tokenHash = $hash; return $this; }
    public function getFamilyId(): string { return $this->familyId; }
    public function setFamilyId(string $familyId): self { $this->familyId = $familyId; return $this; }
    public function getFamilyStartedAt(): \DateTimeImmutable { return $this->familyStartedAt; }
    public function setFamilyStartedAt(\DateTimeImmutable $d): self { $this->familyStartedAt = $d; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $d): self { $this->createdAt = $d; return $this; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function setExpiresAt(\DateTimeImmutable $d): self { $this->expiresAt = $d; return $this; }
    public function getUsedAt(): ?\DateTimeImmutable { return $this->usedAt; }
    public function getRevokedAt(): ?\DateTimeImmutable { return $this->revokedAt; }
    public function getUserAgent(): ?string { return $this->userAgent; }
    public function setUserAgent(?string $ua): self { $this->userAgent = $ua; return $this; }
    public function getIp(): ?string { return $this->ip; }
    public function setIp(?string $ip): self { $this->ip = $ip; return $this; }

    public function isUsed(): bool { return $this->usedAt !== null; }
    public function isRevoked(): bool { return $this->revokedAt !== null; }
    public function isExpired(\DateTimeImmutable $now): bool { return $this->expiresAt <= $now; }
    public function markUsed(\DateTimeImmutable $now): self { $this->usedAt = $now; return $this; }
}
