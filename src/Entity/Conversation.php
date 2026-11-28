<?php

namespace App\Entity;

use App\Repository\ConversationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Private messages between two members. The member with the lowest id is always "first".
 */
#[ORM\Entity(repositoryClass: ConversationRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_conversation_pair', fields: ['first', 'second'])]
#[ORM\Index(name: 'idx_conversation_second', fields: ['second'])]
class Conversation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $first;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $second;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $lastMessageAt = null;

    public function __construct(User $a, User $b)
    {
        [$this->first, $this->second] = (int) $a->getId() < (int) $b->getId() ? [$a, $b] : [$b, $a];
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function involves(User $user): bool
    {
        return $user === $this->first || $user === $this->second;
    }

    public function other(User $user): User
    {
        return $user === $this->first ? $this->second : $this->first;
    }

    /**
     * @return array{0: User, 1: User}
     */
    public function getParticipants(): array
    {
        return [$this->first, $this->second];
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getLastMessageAt(): ?\DateTimeImmutable
    {
        return $this->lastMessageAt;
    }

    public function touch(\DateTimeImmutable $at): void
    {
        $this->lastMessageAt = $at;
    }
}
