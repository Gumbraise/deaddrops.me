<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\Friend;
use App\Entity\Friendship;
use App\Repository\FriendshipRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<Friend>
 */
final readonly class FriendProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private FriendshipRepository $friendshipRepository,
        private FriendViews $views,
    ) {
    }

    /**
     * @return list<Friend>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->currentUser->get();
        $friends = array_map(fn (Friendship $friendship): Friend => $this->views->friend($friendship, $user), $this->friendshipRepository->findFriendshipsOf($user));
        usort($friends, static fn (Friend $a, Friend $b): int => strcasecmp($a->username, $b->username));

        return $friends;
    }
}
