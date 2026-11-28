<?php

namespace App\Entity;

use App\Repository\DeaddropUnlockRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A paid drop a user unlocked with tokens: they see it for good.
 */
#[ORM\Entity(repositoryClass: DeaddropUnlockRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_deaddrop_unlock', fields: ['user', 'deaddrop'])]
class DeaddropUnlock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Deaddrop $deaddrop;

    /** The price paid, in tokens. */
    #[ORM\Column]
    private int $price;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, Deaddrop $deaddrop, int $price)
    {
        $this->user = $user;
        $this->deaddrop = $deaddrop;
        $this->price = $price;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getDeaddrop(): Deaddrop
    {
        return $this->deaddrop;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
