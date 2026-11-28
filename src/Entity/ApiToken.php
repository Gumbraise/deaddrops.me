<?php

namespace App\Entity;

use App\Repository\ApiTokenRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A token the mobile app sends as "Authorization: Bearer". Only its SHA-256 hash is stored.
 */
#[ORM\Entity(repositoryClass: ApiTokenRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_api_token_hash', fields: ['tokenHash'])]
class ApiToken
{
    /** Tokens live 90 days and are extended while they are used. */
    public const string LIFETIME = '+90 days';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 64)]
    private string $tokenHash;

    /** The device the token was issued to, as the app names it. */
    #[ORM\Column(length: 100)]
    private string $name;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $lastUsedAt;

    #[ORM\Column]
    private \DateTimeImmutable $expiresAt;

    public function __construct(User $user, string $tokenHash, string $name)
    {
        $this->user = $user;
        $this->tokenHash = $tokenHash;
        $this->name = mb_substr($name, 0, 100);
        $this->createdAt = $this->lastUsedAt = new \DateTimeImmutable();
        $this->expiresAt = $this->createdAt->modify(self::LIFETIME);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastUsedAt(): \DateTimeImmutable
    {
        return $this->lastUsedAt;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isExpired(?\DateTimeImmutable $now = null): bool
    {
        return $this->expiresAt <= ($now ?? new \DateTimeImmutable());
    }

    /**
     * Records a use. Returns true when something changed, at most once an hour.
     */
    public function use(?\DateTimeImmutable $now = null): bool
    {
        $now ??= new \DateTimeImmutable();
        if ($this->lastUsedAt > $now->modify('-1 hour')) {
            return false;
        }

        $this->lastUsedAt = $now;
        $this->expiresAt = $now->modify(self::LIFETIME);

        return true;
    }
}
