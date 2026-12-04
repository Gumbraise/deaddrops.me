<?php

namespace App\Entity;

use App\Billing\TokenTransactionType;
use App\Repository\TokenTransactionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One movement on the token balance of a user. The balance on User is the sum of them.
 *
 * The reference makes a credit happen once only, whatever how many times the store notifies it.
 *
 * Free tokens (rewarded ads) spend like the others, but never pay the creator of a drop: freeAmount is the part of
 * the amount made of them. It stays internal: members only see tokens.
 */
#[ORM\Entity(repositoryClass: TokenTransactionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_token_transaction_reference', fields: ['reference'])]
#[ORM\Index(name: 'idx_token_transaction_user_date', fields: ['user', 'createdAt'])]
class TokenTransaction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    /** Positive for a credit, negative for a debit. */
    #[ORM\Column]
    private int $amount;

    /** The part of the amount that is free tokens, with the same sign. */
    #[ORM\Column(options: ['default' => 0])]
    private int $freeAmount;

    #[ORM\Column(length: 20, enumType: TokenTransactionType::class)]
    private TokenTransactionType $type;

    #[ORM\Column(length: 191, nullable: true)]
    private ?string $reference;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Deaddrop $deaddrop;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, int $amount, TokenTransactionType $type, ?string $reference = null, ?Deaddrop $deaddrop = null, int $freeAmount = 0)
    {
        $this->user = $user;
        $this->amount = $amount;
        $this->freeAmount = $freeAmount;
        $this->type = $type;
        $this->reference = $reference;
        $this->deaddrop = $deaddrop;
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

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getFreeAmount(): int
    {
        return $this->freeAmount;
    }

    public function getType(): TokenTransactionType
    {
        return $this->type;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function getDeaddrop(): ?Deaddrop
    {
        return $this->deaddrop;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
