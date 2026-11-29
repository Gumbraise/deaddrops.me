<?php

namespace App\Security;

use App\Billing\SubscriptionManager;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * "PREMIUM": the features of the subscription (lists, sorting, offline drops, statistics).
 *
 * @extends Voter<string, mixed>
 */
final class PremiumVoter extends Voter
{
    public const string PREMIUM = 'PREMIUM';

    public function __construct(
        private readonly SubscriptionManager $subscriptionManager,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::PREMIUM === $attribute;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            $vote?->addReason('Log in to use the features of deaddrops.me Premium.');

            return false;
        }

        if (!$this->subscriptionManager->isSubscribed($user)) {
            $vote?->addReason('This is a feature of deaddrops.me Premium.');

            return false;
        }

        return true;
    }
}
