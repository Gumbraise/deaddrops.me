<?php

namespace App\Billing\RevenueCat;

use App\Billing\BillingProvider;
use App\Billing\Catalog;
use App\Billing\SubscriptionManager;
use App\Billing\SubscriptionStatus;
use App\Entity\User;
use App\Repository\SubscriptionRepository;

/**
 * Copies the subscriptions of a user from RevenueCat. Reading the whole state, rather than applying each event,
 * stays right whatever the order of the events, and when RevenueCat moves a purchase to another account.
 */
final readonly class SubscriptionSynchronizer
{
    public function __construct(
        private RevenueCatClient $client,
        private SubscriptionManager $subscriptionManager,
        private SubscriptionRepository $subscriptionRepository,
        private Catalog $catalog,
    ) {
    }

    public function sync(User $user): void
    {
        $now = new \DateTimeImmutable();
        $seen = [];

        foreach ($this->client->subscriptions($user->getBillingId()) as $productId => $data) {
            if (!$this->catalog->isSubscription((string) $productId) || !\is_array($data)) {
                continue;
            }

            $expiresAt = self::date($data['expires_date'] ?? null) ?? $now;
            $graceEndsAt = self::date($data['grace_period_expires_date'] ?? null);
            $status = match (true) {
                null !== ($data['refunded_at'] ?? null) => SubscriptionStatus::Revoked,
                null !== $graceEndsAt && $graceEndsAt > $now && $expiresAt <= $now => SubscriptionStatus::Grace,
                $expiresAt > $now => SubscriptionStatus::Active,
                default => SubscriptionStatus::Expired,
            };
            if (SubscriptionStatus::Grace === $status) {
                $expiresAt = $graceEndsAt ?? $expiresAt;
            }

            $externalId = $user->getBillingId().':'.$productId;
            $seen[$externalId] = true;
            $this->subscriptionManager->sync(
                BillingProvider::fromRevenueCatStore((string) ($data['store'] ?? '')),
                $externalId,
                $user,
                (string) $productId,
                $status,
                $expiresAt,
                null === ($data['unsubscribe_detected_at'] ?? null) && null === ($data['billing_issues_detected_at'] ?? null),
            );
        }

        // Gone from RevenueCat (moved to another account): no longer this user's. Offered ones never were there.
        foreach ($this->subscriptionRepository->findBy(['user' => $user]) as $subscription) {
            if (BillingProvider::Manual !== $subscription->getProvider() && !isset($seen[$subscription->getExternalId()]) && $subscription->isActive($now)) {
                $this->subscriptionManager->sync($subscription->getProvider(), $subscription->getExternalId(), $user, $subscription->getProductId(), SubscriptionStatus::Expired, $now, false);
            }
        }
    }

    private static function date(mixed $value): ?\DateTimeImmutable
    {
        return \is_string($value) && '' !== $value ? new \DateTimeImmutable($value) : null;
    }
}
