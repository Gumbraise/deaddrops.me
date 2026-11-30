<?php

namespace App\State\Moderation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\BlockedUser;
use App\Entity\UserBlock;
use App\Profile\PictureUrls;
use App\Repository\UserBlockRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<BlockedUser>
 */
final readonly class BlockedUserProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserBlockRepository $blockRepository,
        private PictureUrls $pictureUrls,
    ) {
    }

    /**
     * @return list<BlockedUser>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(fn (UserBlock $block) => new BlockedUser(
            username: $block->getBlocked()->getUsername(),
            avatarUrl: $this->pictureUrls->avatar($block->getBlocked()),
            since: $block->getCreatedAt(),
        ), $this->blockRepository->findByBlocker($this->currentUser->get()));
    }
}
