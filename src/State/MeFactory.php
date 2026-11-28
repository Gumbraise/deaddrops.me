<?php

namespace App\State;

use App\ApiResource\Me;
use App\Entity\User;
use App\Enum\LogType;
use App\Profile\PictureUrls;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;

final readonly class MeFactory
{
    public function __construct(
        private PictureUrls $pictureUrls,
        private DeaddropRepository $deaddropRepository,
        private DeaddropReportRepository $reportRepository,
    ) {
    }

    public function create(User $user): Me
    {
        return new Me(
            id: (int) $user->getId(),
            username: $user->getUsername(),
            email: $user->getEmail(),
            createdAt: $user->getCreatedAt(),
            marketingOptIn: $user->isMarketingOptIn(),
            avatarUrl: $this->pictureUrls->avatar($user),
            friendCode: $user->getFriendCode(),
            deaddropCounts: $this->deaddropRepository->countByAuthorAndState($user),
            foundCount: $this->reportRepository->countDeaddropsLoggedBy($user, LogType::Found),
        );
    }
}
