<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Friend\FriendManager;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class RemoveFriendRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private FriendshipLookup $lookup,
        private FriendManager $friendManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $friendship = $this->lookup->forUser((int) ($uriVariables['id'] ?? 0), $this->currentUser->get());
        if ($friendship->isAccepted()) {
            throw new NotFoundHttpException('Friend request not found.');
        }

        $this->friendManager->remove($friendship);

        return null;
    }
}
