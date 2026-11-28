<?php

namespace App\State\Friend;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\ActivityEntry;
use App\Entity\DeaddropReport;
use App\Repository\DeaddropReportRepository;
use App\Repository\FriendshipRepository;
use App\State\Profile\CurrentUser;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @implements ProviderInterface<ActivityEntry>
 */
final readonly class ActivityProvider implements ProviderInterface
{
    public function __construct(
        private CurrentUser $currentUser,
        private FriendshipRepository $friendshipRepository,
        private DeaddropReportRepository $reportRepository,
        private FriendViews $views,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @return list<ActivityEntry>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $friendIds = $this->friendshipRepository->findFriendIds($this->currentUser->get());

        return array_map(fn (DeaddropReport $entry): ActivityEntry => new ActivityEntry(
            id: (int) $entry->getId(),
            type: $entry->getType(),
            comment: $entry->getComment(),
            photoUrl: null === $entry->getPhoto() ? null : $this->urlGenerator->generate('app_deaddrop_image', ['filename' => $entry->getPhoto()], UrlGeneratorInterface::ABSOLUTE_URL),
            visitedOn: $entry->getVisitedOn(),
            createdAt: $entry->getCreatedAt(),
            author: $this->views->user($entry->getAuthor() ?? throw new \LogicException()),
            deaddropId: (int) $entry->getDeaddrop()->getId(),
            deaddropName: $entry->getDeaddrop()->getName(),
            deaddropStatus: $entry->getDeaddrop()->getStatus(),
            countryCode: $entry->getDeaddrop()->getCountryCode(),
        ), $this->reportRepository->findLatestByAuthors($friendIds));
    }
}
