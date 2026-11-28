<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\FriendRequest;
use App\Entity\Friendship;
use App\Repository\FriendshipRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<FriendRequest>
 */
final readonly class FriendRequestProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private FriendshipRepository $friendshipRepository,
        private FriendViews $views,
    ) {
    }

    /**
     * @return list<FriendRequest>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $user = $this->currentUser->get();

        return array_map(fn (Friendship $friendship): FriendRequest => $this->views->request($friendship, $user), $this->friendshipRepository->findPendingOf($user));
    }
}
