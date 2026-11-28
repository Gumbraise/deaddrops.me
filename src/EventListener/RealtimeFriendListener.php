<?php

namespace App\EventListener;

use App\Event\FriendRequestAccepted;
use App\Event\FriendRequestSent;
use App\Messaging\Realtime;
use App\State\Friend\FriendViews;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Tells the mobile app live about friend requests and accepted requests.
 */
final readonly class RealtimeFriendListener
{
    public function __construct(
        private Realtime $realtime,
        private FriendViews $views,
    ) {
    }

    #[AsEventListener]
    public function onSent(FriendRequestSent $event): void
    {
        $friendship = $event->friendship;
        $addressee = $friendship->getAddressee();
        $this->realtime->push($addressee, 'friend_request', ['request' => $this->views->request($friendship, $addressee)]);
    }

    #[AsEventListener]
    public function onAccepted(FriendRequestAccepted $event): void
    {
        $friendship = $event->friendship;
        $requester = $friendship->getRequester();
        $this->realtime->push($requester, 'friend_accepted', ['friend' => $this->views->friend($friendship, $requester)]);
    }
}
