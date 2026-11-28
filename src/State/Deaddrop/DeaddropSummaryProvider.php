<?php

namespace App\State\Deaddrop;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\DeaddropSummary;
use App\Billing\PaidDropAccess;
use App\Deaddrop\LocationPrecision;
use App\Entity\Deaddrop;
use App\Entity\User;
use App\Enum\DeaddropState;
use App\Geo\BoundingBox;
use App\Profile\PictureUrls;
use App\Repository\DeaddropReportRepository;
use App\Repository\DeaddropRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * @implements ProviderInterface<DeaddropSummary>
 */
final readonly class DeaddropSummaryProvider implements ProviderInterface
{
    private const int IN_VIEW_LIMIT = 200;

    public function __construct(
        private DeaddropRepository $deaddropRepository,
        private DeaddropReportRepository $reportRepository,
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

        if ('deaddrop_summary_logged' === $operation->getName()) {
            \assert(null !== $user);
            $summaries = [];
            foreach ($this->reportRepository->findLatestPerDeaddropBy($user) as $entry) {
                $summary = $this->summary($entry->getDeaddrop(), true);
                $summary->lastLogType = $entry->getType();
                $summary->lastLogVisitedOn = $entry->getVisitedOn();
                $summaries[] = $summary;
            }

            return $summaries;
        }

        $deaddrops = match ($operation->getName()) {
            'deaddrop_summary_in_view' => $this->inView((string) $parameters?->get('bbox')?->getValue()),
            'deaddrop_summary_search' => $this->deaddropRepository->searchByName((string) $parameters?->get('q')?->getValue()),
            'deaddrop_summary_mine' => $this->deaddropRepository->findByAuthor($user ?? throw new \LogicException(), DeaddropState::from((string) $parameters?->get('state')?->getValue())),
            default => throw new \LogicException('Unknown operation.'),
        };

        $members = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);
        $locked = $this->paidDropAccess->lockedAmong($user, array_map(static fn (Deaddrop $deaddrop): int => (int) $deaddrop->getId(), $deaddrops));

        return array_map(fn (Deaddrop $deaddrop): DeaddropSummary => $this->summary($deaddrop, $members, isset($locked[$deaddrop->getId()])), $deaddrops);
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
