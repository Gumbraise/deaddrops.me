<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\ApiResource\FriendRequest;
use App\Entity\User;
use App\Friend\FriendManager;
use App\Friend\FriendRequestInput;
use App\Friend\FriendshipException;
use App\Repository\UserRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProcessorInterface<FriendRequestInput, FriendRequest>
 */
final readonly class SendFriendRequestProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserRepository $userRepository,
        private FriendManager $friendManager,
        private FriendViews $views,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): FriendRequest
    {
        $user = $this->currentUser->get();
        $other = null !== $data->friendCode && '' !== trim($data->friendCode)
            ? $this->userRepository->findOneBy(['friendCode' => User::normalizeFriendCode($data->friendCode)])
            : $this->userRepository->findOneByUsername((string) $data->username);
        if (null === $other) {
            throw new NotFoundHttpException('Nobody uses this username or friend code.');
        }

        try {
            return $this->views->request($this->friendManager->request($user, $other), $user);
        } catch (FriendshipException $e) {
            throw new ConflictHttpException($e->getMessage(), $e);
        }
    }
}
