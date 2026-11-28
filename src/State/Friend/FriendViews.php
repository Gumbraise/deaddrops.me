<?php

namespace App\State\Friend;

use App\ApiResource\Friend;
use App\ApiResource\FriendRequest;
use App\ApiResource\UserSummary;
use App\Entity\Friendship;
use App\Entity\User;
use App\Profile\PictureUrls;

final readonly class FriendViews
{
    public function __construct(
        private PictureUrls $pictureUrls,
    ) {
    }

    public function user(User $user): UserSummary
    {
        return new UserSummary($user->getUsername(), $this->pictureUrls->avatar($user));
    }

    public function friend(Friendship $friendship, User $viewer): Friend
    {
        $other = $friendship->other($viewer);

        return new Friend($other->getUsername(), $this->pictureUrls->avatar($other), $friendship->getAcceptedAt() ?? $friendship->getCreatedAt());
    }

    public function request(Friendship $friendship, User $viewer): FriendRequest
    {
        return new FriendRequest(
            id: (int) $friendship->getId(),
            direction: $friendship->getRequester() === $viewer ? 'outgoing' : 'incoming',
            status: $friendship->getStatus()->value,
            user: $this->user($friendship->other($viewer)),
            createdAt: $friendship->getCreatedAt(),
        );
    }
}
