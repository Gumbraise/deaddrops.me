<?php

namespace App\EventListener;

use App\Billing\TokenTransactionType;
use App\Enum\LogType;
use App\Event\DeaddropUnlocked;
use App\Event\FriendRequestAccepted;
use App\Event\FriendRequestSent;
use App\Event\LogbookSigned;
use App\Event\MessageSent;
use App\Event\TokensCredited;
use App\Push\PushNotifier;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * What reaches the phone when the app is closed. The links open the right screen of the app.
 */
final readonly class PushNotificationListener
{
    public function __construct(
        private PushNotifier $notifier,
    ) {
    }

    #[AsEventListener]
    public function onMessage(MessageSent $event): void
    {
        $message = $event->message;
        $sender = $message->getSender();
        $recipient = $message->getConversation()->other($sender);

        $this->notifier->notify(
            $recipient,
            '@'.$sender->getUsername(),
            $message->getBody() ?? '📷 Photo',
            'deaddrops://chat/'.$message->getConversation()->getId(),
        );
    }

    #[AsEventListener]
    public function onFriendRequest(FriendRequestSent $event): void
    {
        $requester = $event->friendship->getRequester();

        $this->notifier->notify(
            $event->friendship->getAddressee(),
            'New friend request',
            \sprintf('@%s wants to be your friend.', $requester->getUsername()),
            'deaddrops://user/'.rawurlencode($requester->getUsername()),
        );
    }

    #[AsEventListener]
    public function onFriendAccepted(FriendRequestAccepted $event): void
    {
        $addressee = $event->friendship->getAddressee();

        $this->notifier->notify(
            $event->friendship->getRequester(),
            'You have a new friend',
            \sprintf('@%s accepted your friend request.', $addressee->getUsername()),
            'deaddrops://user/'.rawurlencode($addressee->getUsername()),
        );
    }

    /**
     * Like the email: the owner of a drop hears about each entry in its logbook.
     */
    #[AsEventListener]
    public function onLogbookSigned(LogbookSigned $event): void
    {
        $entry = $event->entry;
        $deaddrop = $entry->getDeaddrop();
        $owner = $deaddrop->getAuthor();
        if (null === $owner || $owner === $entry->getAuthor()) {
            return;
        }

        $who = null === $entry->getAuthor() ? 'Someone' : '@'.$entry->getAuthor()->getUsername();
        $what = match ($entry->getType()) {
            LogType::Found => 'found',
            LogType::NotFound => 'could not find',
            LogType::Dead => 'reported as dead',
            default => 'left a note on',
        };

        $this->notifier->notify(
            $owner,
            $deaddrop->getName(),
            \sprintf('%s %s your drop.%s', $who, $what, null === $entry->getComment() ? '' : ' “'.$entry->getComment().'”'),
            'deaddrops://deaddrop/'.$deaddrop->getId(),
        );
    }

    #[AsEventListener]
    public function onUnlock(DeaddropUnlocked $event): void
    {
        $creator = $event->deaddrop->getAuthor();
        if (null === $creator) {
            return;
        }

        $unlocked = \sprintf('@%s unlocked your drop', $event->buyer->getUsername());
        $this->notifier->notify(
            $creator,
            $event->deaddrop->getName(),
            match (true) {
                0 < $event->creatorShare => \sprintf('%s: +%d tokens.', $unlocked, $event->creatorShare),
                $event->creatorSubscribed => $unlocked.'.',
                default => $unlocked.'. Subscribe to Premium to get tokens for it.',
            },
            'deaddrops://deaddrop/'.$event->deaddrop->getId(),
        );
    }

    /**
     * A pack of tokens bought at the store, or the monthly tokens of Premium: the wallet shows them.
     */
    #[AsEventListener]
    public function onTokensCredited(TokensCredited $event): void
    {
        [$title, $body] = match ($event->type) {
            TokenTransactionType::Purchase => ['Tokens added', \sprintf('+%d tokens are in your wallet. Unlock paid drops on the map.', $event->amount)],
            TokenTransactionType::Allowance => ['Premium', \sprintf('Your %d monthly tokens are in your wallet.', $event->amount)],
            default => [null, null],
        };
        if (null === $title || $event->amount <= 0) {
            return;
        }

        $this->notifier->notify($event->user, $title, $body, 'deaddrops://wallet');
    }
}
