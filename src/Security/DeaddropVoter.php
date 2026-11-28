<?php

namespace App\Security;

use App\Billing\SubscriptionManager;
use App\Entity\Deaddrop;
use App\Entity\User;
use App\Repository\DeaddropUnlockRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * What a visitor can do with drops. Anonymous visitors only see public information,
 * and paid drops only show their details to their creator and to the members who unlocked them.
 *
 * @extends Voter<string, mixed>
 */
final class DeaddropVoter extends Voter
{
    /** Exact position, address, description, pictures and logbook. With a drop as subject, also checks it is not locked. */
    public const string VIEW_DETAILS = 'DEADDROP_VIEW_DETAILS';
    public const string CREATE = 'DEADDROP_CREATE';
    /** Sign the logbook. With a drop as subject, also checks it is not locked. */
    public const string REPORT = 'DEADDROP_REPORT';
    /** Make a drop paid or change its price: its creator, while subscribed. */
    public const string SET_PRICE = 'DEADDROP_SET_PRICE';

    public function __construct(
        private readonly DeaddropUnlockRepository $unlockRepository,
        private readonly SubscriptionManager $subscriptionManager,
    ) {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW_DETAILS, self::CREATE, self::REPORT, self::SET_PRICE], true)
            && (null === $subject || $subject instanceof Deaddrop);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            $vote?->addReason('You must be logged in.');

            return false;
        }

        if (!$subject instanceof Deaddrop) {
            return self::SET_PRICE !== $attribute;
        }

        $isCreator = $subject->getAuthor()?->getId() === $user->getId();

        if (self::SET_PRICE === $attribute) {
            if (!$isCreator) {
                $vote?->addReason('Only the creator of a drop can set its price.');

                return false;
            }
            if (!$this->subscriptionManager->isSubscribed($user)) {
                $vote?->addReason('Subscribe to deaddrops.me to sell your drops for tokens.');

                return false;
            }

            return true;
        }

        if ($subject->isPaid() && !$isCreator && !$this->unlockRepository->isUnlocked($user, $subject)) {
            $vote?->addReason('Unlock this drop to see it.');

            return false;
        }

        return true;
    }
}
