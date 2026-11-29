<?php

namespace App\State\Deaddrop;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DeaddropSummary;
use App\Billing\PaidDropAccess;
use App\Deaddrop\DeaddropSort;
use App\Deaddrop\LocationPrecision;
use App\Entity\Deaddrop;
use App\Entity\User;
use App\Enum\DeaddropState;
use App\Geo\BoundingBox;
use App\Profile\PictureUrls;
use App\Repository\DeaddropListRepository;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use App\Security\PremiumVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @implements ProviderInterface<DeaddropSummary>
 */
final readonly class DeaddropSummaryProvider implements ProviderInterface
{
    private const int IN_VIEW_LIMIT = 200;

    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropReportRepository $reportRepository,
        private DeaddropListRepository $listRepository,
        private PictureUrls $pictureUrls,
        private PaidDropAccess $paidDropAccess,
        private Security $security,
    ) {
    }

    /**
     * @return list<DeaddropSummary>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $parameters = $operation->getParameters();
        $user = $this->security->getUser();
        $user = $user instanceof User ? $user : null;

        // Sorting is a Premium feature: checked before any work.
        $sort = $parameters?->get('sort')?->getValue();
        $sort = \is_string($sort) && '' !== $sort ? $sort : null;
        if (null !== $sort && !$this->security->isGranted(PremiumVoter::PREMIUM)) {
            throw new AccessDeniedHttpException('Sorting is a feature of deaddrops.me Premium.');
        }

        if ('deaddrop_summary_logged' === $operation->getName()) {
            \assert(null !== $user);
            $summaries = [];
            foreach ($this->reportRepository->findLatestPerDeaddropBy($user) as $entry) {
                $summary = $this->summary($entry->getDeaddrop(), true);
                $summary->lastLogType = $entry->getType();
                $summary->lastLogVisitedOn = $entry->getVisitedOn();
                $summaries[] = $summary;
            }

            return $this->finish($summaries, $sort, $parameters);
        }

        $deaddrops = match ($operation->getName()) {
            'deaddrop_summary_in_view' => $this->inView((string) $parameters?->get('bbox')?->getValue()),
            'deaddrop_summary_search' => $this->deaddropRepository->searchByName((string) $parameters?->get('q')?->getValue()),
            'deaddrop_summary_mine' => $this->deaddropRepository->findByAuthor($user ?? throw new \LogicException(), DeaddropState::from((string) $parameters?->get('state')?->getValue())),
            'deaddrop_summary_list' => $this->inList((int) ($uriVariables['id'] ?? 0), $user),
            default => throw new \LogicException('Unknown operation.'),
        };

        $members = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);
        $locked = $this->paidDropAccess->lockedAmong($user, array_map(static fn (Deaddrop $deaddrop): int => (int) $deaddrop->getId(), $deaddrops));

        return $this->finish(array_map(fn (Deaddrop $deaddrop): DeaddropSummary => $this->summary($deaddrop, $members, isset($locked[$deaddrop->getId()])), $deaddrops), $sort, $parameters);
    }

    /**
     * Fills in the find counts and distances, then sorts when asked.
     *
     * @param list<DeaddropSummary> $summaries
     *
     * @return list<DeaddropSummary>
     */
    private function finish(array $summaries, ?string $sort, mixed $parameters): array
    {
        $found = $this->reportRepository->countFoundByDeaddrops(array_map(static fn (DeaddropSummary $summary): int => $summary->id, $summaries));
        $latitude = $parameters?->get('lat')?->getValue();
        $longitude = $parameters?->get('lng')?->getValue();
        $hasPosition = is_numeric($latitude) && is_numeric($longitude);

        foreach ($summaries as $summary) {
            $summary->foundCount = $found[$summary->id] ?? 0;
            if ($hasPosition) {
                $summary->distance = DeaddropSort::distance((float) $latitude, (float) $longitude, $summary->latitude, $summary->longitude);
            }
        }

        return null === $sort ? $summaries : DeaddropSort::apply($sort, $summaries);
    }

    /**
     * @return list<Deaddrop> the visible drops of a list of the user
     */
    private function inList(int $listId, ?User $user): array
    {
        $list = null !== $user ? $this->listRepository->findOneOwnedBy($listId, $user) : null;
        if (null === $list) {
            throw new NotFoundHttpException('List not found.');
        }

        // A drop unpublished since it was added stays in the list, but only its author sees it.
        return array_values(array_filter($this->listRepository->findDeaddrops($list), static fn (Deaddrop $deaddrop): bool => $deaddrop->isVisibleTo($user)));
    }

    /**
     * @return list<Deaddrop>
     */
    private function inView(string $bbox): array
    {
        try {
            $box = BoundingBox::fromString($bbox);
        } catch (\InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        }

        $ids = array_map(static fn (array $row): int => $row['id'], $this->deaddropRepository->findMarkersInBounds($box, self::IN_VIEW_LIMIT));

        return [] === $ids ? [] : $this->deaddropRepository->findBy(['id' => $ids], ['name' => 'ASC']);
    }

    private function summary(Deaddrop $deaddrop, bool $members, bool $locked = false): DeaddropSummary
    {
        $precise = $members && !$locked;
        $summary = new DeaddropSummary();
        $summary->id = (int) $deaddrop->getId();
        $summary->name = $deaddrop->getName();
        $summary->type = $deaddrop->getType();
        $summary->status = $deaddrop->getStatus();
        $summary->state = $deaddrop->getState();
        $summary->countryCode = $deaddrop->getCountryCode();
        $summary->precise = $precise;
        $summary->latitude = $precise ? $deaddrop->getLatitude() : LocationPrecision::approximate($deaddrop->getLatitude());
        $summary->longitude = $precise ? $deaddrop->getLongitude() : LocationPrecision::approximate($deaddrop->getLongitude());
        $summary->coverUrl = $precise ? $this->pictureUrls->deaddropCover($deaddrop) : null;
        $summary->tokenPrice = $deaddrop->getTokenPrice();
        $summary->locked = $locked;
        $summary->createdAt = $deaddrop->getCreatedAt();

        return $summary;
    }
}
