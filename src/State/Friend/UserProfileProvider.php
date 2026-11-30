<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\UserProfile;
use App\Enum\DeaddropState;
use App\Enum\LogType;
use App\Profile\PictureUrls;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
use App\Repository\FriendshipRepository;
use App\Repository\UserBlockRepository;
use App\Repository\UserRepository;
use App\State\Profile\CurrentUser;

/**
 * @implements ProviderInterface<UserProfile>
 */
final readonly class UserProfileProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private UserRepository $userRepository,
        private FriendshipRepository $friendshipRepository,
        private DeaddropRepository $deaddropRepository,
        private DeaddropReportRepository $reportRepository,
        private PictureUrls $pictureUrls,
        private UserBlockRepository $blockRepository,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?UserProfile
    {
        $viewer = $this->currentUser->get();
        $user = $this->userRepository->findOneByUsername((string) ($uriVariables['username'] ?? ''));
        if (null === $user) {
            return null;
        }

        $friendship = $viewer === $user ? null : $this->friendshipRepository->findBetween($viewer, $user);
        $status = match (true) {
            $viewer === $user => 'self',
            null === $friendship => 'none',
            $friendship->isAccepted() => 'friends',
            $friendship->getRequester() === $viewer => 'outgoing',
            default => 'incoming',
        };

        return new UserProfile(
            username: $user->getUsername(),
            avatarUrl: $this->pictureUrls->avatar($user),
            joinedAt: $user->getCreatedAt(),
            publishedCount: $this->deaddropRepository->countByAuthorAndState($user)[DeaddropState::Published->value],
            foundCount: $this->reportRepository->countDeaddropsLoggedBy($user, LogType::Found),
            friendship: $status,
            friendRequestId: null !== $friendship && !$friendship->isAccepted() ? $friendship->getId() : null,
            friendsSince: $friendship?->getAcceptedAt(),
            blocked: $viewer !== $user && null !== $this->blockRepository->findOne($viewer, $user),
        );
    }
}
