<?php

namespace App\Deaddrop;

use App\ApiResource\DeaddropSummary;
use App\Billing\PaidDropAccess;
use App\Entity\Deaddrop;
use App\Entity\User;
use App\Profile\PictureUrls;
use App\Repository\DeaddropReportRepository;
use App\Security\DeaddropVoter;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Builds the summaries of drops shown in lists (map list, search, lists of a subscriber...), for the API and
 * the website: precise or approximate position, find counts, distance, and the Premium sorts.
 */
final readonly class DeaddropSummaries
{
    public function __construct(
        private DeaddropReportRepository $reportRepository,
        private PictureUrls $pictureUrls,
        private PaidDropAccess $paidDropAccess,
        private Security $security,
    ) {
    }

    /**
     * @param list<Deaddrop> $deaddrops
     *
     * @return list<DeaddropSummary>
     */
    public function createAll(array $deaddrops, ?User $viewer): array
    {
        $members = $this->security->isGranted(DeaddropVoter::VIEW_DETAILS);
        $locked = $this->paidDropAccess->lockedAmong($viewer, array_map(static fn (Deaddrop $deaddrop): int => (int) $deaddrop->getId(), $deaddrops));

        return array_map(fn (Deaddrop $deaddrop): DeaddropSummary => $this->create($deaddrop, $members, isset($locked[$deaddrop->getId()])), $deaddrops);
    }

    public function create(Deaddrop $deaddrop, bool $members, bool $locked = false): DeaddropSummary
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

    /**
     * Fills in the find counts and the distances from a position, then sorts when asked.
     *
     * @param list<DeaddropSummary> $summaries
     *
     * @return list<DeaddropSummary>
     */
    public function finish(array $summaries, ?string $sort = null, ?float $latitude = null, ?float $longitude = null): array
    {
        $found = $this->reportRepository->countFoundByDeaddrops(array_map(static fn (DeaddropSummary $summary): int => $summary->id, $summaries));

        foreach ($summaries as $summary) {
            $summary->foundCount = $found[$summary->id] ?? 0;
            if (null !== $latitude && null !== $longitude) {
                $summary->distance = DeaddropSort::distance($latitude, $longitude, $summary->latitude, $summary->longitude);
            }
        }

        return null === $sort ? $summaries : DeaddropSort::apply($sort, $summaries);
    }
}
