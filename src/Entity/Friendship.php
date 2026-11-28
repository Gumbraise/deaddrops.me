<?php

namespace App\Entity;

use App\Enum\FriendshipStatus;
use App\Repository\FriendshipRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A friend request, and once accepted, a friendship. One row per pair of users.
 */
#[ORM\Entity(repositoryClass: FriendshipRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_friendship_pair', fields: ['requester', 'addressee'])]
#[ORM\Index(name: 'idx_friendship_addressee_status', fields: ['addressee', 'status'])]
class Friendship
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $requester;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $addressee;

    #[ORM\Column(length: 20, enumType: FriendshipStatus::class)]
    private FriendshipStatus $status = FriendshipStatus::Pending;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $acceptedAt = null;

    public function __construct(User $requester, User $addressee)
    {
        $this->requester = $requester;
        $this->addressee = $addressee;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRequester(): User
    {
        return $this->requester;
    }

    public function getAddressee(): User
    {
        return $this->addressee;
    }

    public function getStatus(): FriendshipStatus
    {
        return $this->status;
    }

    public function isAccepted(): bool
    {
        return FriendshipStatus::Accepted === $this->status;
    }

    public function accept(): void
    {
        $this->status = FriendshipStatus::Accepted;
        $this->acceptedAt = new \DateTimeImmutable();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getAcceptedAt(): ?\DateTimeImmutable
    {
        return $this->acceptedAt;
    }

    public function involves(User $user): bool
    {
        return $user === $this->requester || $user === $this->addressee;
    }

    public function other(User $user): User
    {
        return $user === $this->requester ? $this->addressee : $this->requester;
    }
}
