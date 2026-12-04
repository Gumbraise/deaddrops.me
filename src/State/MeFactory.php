<?php

namespace App\State;

use App\ApiResource\Me;
use App\Billing\BillingProvider;
use App\Entity\User;
use App\Enum\LogType;
use App\Profile\PictureUrls;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
use App\Repository\SubscriptionRepository;

final readonly class MeFactory
{
    public function __construct(
        private PictureUrls $pictureUrls,
        private SubscriptionRepository $subscriptionRepository,
        private DeaddropRepository $deaddropRepository,
        private DeaddropReportRepository $reportRepository,
    ) {
    }

    public function create(User $user): Me
    {
        $subscription = $this->subscriptionRepository->findActiveFor($user);

        return new Me(
            id: (int) $user->getId(),
            username: $user->getUsername(),
            email: $user->getEmail(),
            createdAt: $user->getCreatedAt(),
            marketingOptIn: $user->isMarketingOptIn(),
            avatarUrl: $this->pictureUrls->avatar($user),
            friendCode: $user->getFriendCode(),
            deaddropCounts: $this->deaddropRepository->countByAuthorAndState($user),
            foundCount: $this->reportRepository->countDeaddropsLoggedBy($user, LogType::Found),
            tokenBalance: $user->getTokenBalance(),
            // Administrators have Premium without a subscription: no end date, no store
            subscribed: $user->isAdmin() || null !== $subscription,
            subscriptionExpiresAt: $subscription?->getExpiresAt(),
            subscriptionRenews: $subscription?->isAutoRenew() ?? false,
            // An offered subscription is managed nowhere: null, which the app shows as deaddrops.me
            subscriptionStore: BillingProvider::Manual === $subscription?->getProvider() ? null : $subscription?->getProvider()->value,
            billingId: $user->getBillingId(),
        );
    }
}
