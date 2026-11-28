<?php

namespace App\Entity;

use App\Push\PushPlatform;
use App\Repository\PushDeviceRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A phone where the app receives push notifications, by its FCM registration token.
 */
#[ORM\Entity(repositoryClass: PushDeviceRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_push_device_token', fields: ['token'])]
class PushDevice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 255)]
    private string $token;

    #[ORM\Column(length: 10, enumType: PushPlatform::class)]
    private PushPlatform $platform;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $lastSeenAt;

    public function __construct(User $user, string $token, PushPlatform $platform)
    {
        $this->user = $user;
        $this->token = $token;
        $this->platform = $platform;
        $this->createdAt = $this->lastSeenAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getPlatform(): PushPlatform
    {
        return $this->platform;
    }

    public function getLastSeenAt(): \DateTimeImmutable
    {
        return $this->lastSeenAt;
    }

    /**
     * The same phone registered again, maybe by another account after a logout.
     */
    public function refresh(User $user, PushPlatform $platform): void
    {
        $this->user = $user;
        $this->platform = $platform;
        $this->lastSeenAt = new \DateTimeImmutable();
    }
}
