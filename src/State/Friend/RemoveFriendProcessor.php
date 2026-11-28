<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Friend\FriendManager;
use App\Repository\FriendshipRepository;
use App\Repository\UserRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class RemoveFriendProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserRepository $userRepository,
        private FriendshipRepository $friendshipRepository,
        private FriendManager $friendManager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $user = $this->currentUser->get();
        $other = $this->userRepository->findOneByUsername((string) ($uriVariables['username'] ?? ''));
        $friendship = null === $other ? null : $this->friendshipRepository->findBetween($user, $other);
        if (null === $friendship || !$friendship->isAccepted()) {
            throw new NotFoundHttpException('You are not friends.');
        }

        $this->friendManager->remove($friendship);

        return null;
    }
}
