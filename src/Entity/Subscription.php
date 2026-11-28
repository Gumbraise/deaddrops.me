<?php

namespace App\Entity;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionStatus;
use App\Repository\SubscriptionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A deaddrops.me subscription, bought on the App Store, Google Play or the website (Stripe).
 * Kept up to date from the notifications of the store.
 */
#[ORM\Entity(repositoryClass: SubscriptionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_subscription_external', fields: ['provider', 'externalId'])]
class Subscription
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 10, enumType: BillingProvider::class)]
    private BillingProvider $provider;

    /** Apple: original transaction ID. Google: purchase token. Stripe: subscription ID. */
    #[ORM\Column(length: 191)]
    private string $externalId;

    #[ORM\Column(length: 100)]
    private string $productId;

    #[ORM\Column(length: 10, enumType: SubscriptionStatus::class)]
    private SubscriptionStatus $status;

    #[ORM\Column]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column]
    private bool $autoRenew;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct(User $user, BillingProvider $provider, string $externalId, string $productId, SubscriptionStatus $status, \DateTimeImmutable $expiresAt, bool $autoRenew)
    {
        $this->user = $user;
        $this->provider = $provider;
        $this->externalId = $externalId;
        $this->productId = $productId;
        $this->status = $status;
        $this->expiresAt = $expiresAt;
        $this->autoRenew = $autoRenew;
        $this->createdAt = $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getProvider(): BillingProvider
    {
        return $this->provider;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getStatus(): SubscriptionStatus
    {
        return $this->status;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isAutoRenew(): bool
    {
        return $this->autoRenew;
    }

    public function isActive(?\DateTimeImmutable $now = null): bool
    {
        return $this->status->grantsAccess() && $this->expiresAt > ($now ?? new \DateTimeImmutable());
    }

    public function update(User $user, string $productId, SubscriptionStatus $status, \DateTimeImmutable $expiresAt, bool $autoRenew): void
    {
        $this->user = $user;
        $this->productId = $productId;
        $this->status = $status;
        $this->expiresAt = $expiresAt;
        $this->autoRenew = $autoRenew;
        $this->updatedAt = new \DateTimeImmutable();
    }
}
