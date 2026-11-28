<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\Friend;
use App\Friend\FriendManager;
use App\Friend\FriendshipException;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * @implements ProcessorInterface<mixed, Friend>
 */
final readonly class AcceptFriendRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private FriendshipLookup $lookup,
        private FriendManager $friendManager,
        private FriendViews $views,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Friend
    {
        $user = $this->currentUser->get();
        $friendship = $this->lookup->forUser((int) ($uriVariables['id'] ?? 0), $user);

        try {
            return $this->views->friend($this->friendManager->accept($friendship, $user), $user);
        } catch (FriendshipException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }
    }
}
