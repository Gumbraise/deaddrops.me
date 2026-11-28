<?php

namespace App\State\Friend;

use App\Entity\Friendship;
use App\Entity\User;
use App\Repository\FriendshipRepository;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds a request the user takes part in; others are reported as missing.
 */
final readonly class FriendshipLookup
{
    public function __construct(
        private FriendshipRepository $friendshipRepository,
    ) {
    }

    public function forUser(int $id, User $user): Friendship
    {
        $friendship = $this->friendshipRepository->find($id);
        if (null === $friendship || !$friendship->involves($user)) {
            throw new NotFoundHttpException('Friend request not found.');
        }

        return $friendship;
    }
}
