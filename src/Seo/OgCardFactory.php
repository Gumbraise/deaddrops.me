<?php

namespace App\Seo;

use App\Deaddrop\LocationPrecision;
use App\Enum\DeaddropStatus;
use App\Repository\DeaddropRepository;
use Symfony\Component\Intl\Countries;

/**
 * What each Open Graph image shows, from its slug: home, about, guide, countries, country-fr, drop-123.
 * Positions are rounded like for anonymous visitors: an image is public.
 */
final readonly class OgCardFactory
{
    public function __construct(private DeaddropRepository $deaddropRepository)
    {
    }

    public function create(string $slug): ?OgCard
    {
        return match (true) {
            'home' === $slug => $this->page(
                'The world map of USB dead drops',
                'Find the USB dead drops hidden near you',
                'Plug in, share files offline and anonymously, hide your own.',
            ),
            'about' === $slug => $this->page(
                'What is a dead drop?',
                'The offline file-sharing treasure hunt',
                'USB sticks hidden in walls, open to anyone who finds them.',
            ),
            'guide' === $slug => $this->page(
                'Guide',
                'How to find, use and hide a USB dead drop',
                'Step by step: hunt, plug in safely, share, sign the logbook, hide your own.',
            ),
            'countries' === $slug => $this->page(
                'Dead drops by country',
                'USB dead drops around the world',
                'Pick a country and find the drops around you.',
            ),
            1 === preg_match('/^country-([a-z]{2})$/', $slug, $m) => $this->country(strtoupper($m[1])),
            1 === preg_match('/^drop-(\d+)$/', $slug, $m) => $this->drop((int) $m[1]),
            default => null,
        };
    }

    private function page(string $eyebrow, string $title, string $subtitle): OgCard
    {
        $stats = $this->deaddropRepository->statistics();

        return new OgCard(
            eyebrow: $eyebrow,
            title: $title,
            subtitle: $subtitle,
            footer: \sprintf('%s drops · %d countries · deaddrops.me', number_format($stats['total']), $stats['countries']),
            points: $this->points(),
        );
    }

    private function country(string $code): ?OgCard
    {
        if (!Countries::exists($code)) {
            return null;
        }
        $points = $this->points($code);
        if ([] === $points) {
            return null;
        }
        $working = \count(array_filter($points, static fn (array $p): bool => 'working' === $p[2]));
        $name = Countries::getName($code, 'en');

        return new OgCard(
            eyebrow: 'Dead drops · '.$name,
            title: 'USB dead drops in '.$name,
            subtitle: \sprintf('%d hidden %s, %d confirmed working. Go hunt them.', \count($points), 1 === \count($points) ? 'drop' : 'drops', $working),
            footer: 'deaddrops.me',
            points: $points,
            layout: OgCard::REGION,
        );
    }

    private function drop(int $id): ?OgCard
    {
        $deaddrop = $this->deaddropRepository->findOneVisibleTo($id, null);
        if (null === $deaddrop) {
            return null;
        }

        $country = null !== $deaddrop->getCountryCode() && Countries::exists($deaddrop->getCountryCode())
            ? Countries::getName($deaddrop->getCountryCode(), 'en')
            : null;
        $facts = array_filter([
            $deaddrop->getType()->label(),
            null !== $deaddrop->getSizeMb() ? self::capacity($deaddrop->getSizeMb()) : null,
            'since '.$deaddrop->getCreatedAt()->format('Y'),
        ]);

        return new OgCard(
            eyebrow: 'USB dead drop'.(null !== $country ? ' · '.$country : ''),
            title: $deaddrop->getName(),
            subtitle: null !== $country ? 'Hidden somewhere in '.$country.'. Can you find it?' : 'Hidden somewhere. Can you find it?',
            footer: implode(' · ', $facts),
            points: $this->points(),
            layout: OgCard::RADAR,
            focus: [LocationPrecision::approximate($deaddrop->getLatitude()), LocationPrecision::approximate($deaddrop->getLongitude())],
            status: $deaddrop->getStatus()->value,
        );
    }

    /**
     * @return list<array{float, float, string}>
     */
    private function points(?string $countryCode = null): array
    {
        return array_map(
            static fn (array $row): array => [
                LocationPrecision::approximate($row['latitude']),
                LocationPrecision::approximate($row['longitude']),
                $row['status'] instanceof DeaddropStatus ? $row['status']->value : (string) $row['status'],
            ],
            $this->deaddropRepository->findCoordinates($countryCode),
        );
    }

    private static function capacity(int $megabytes): string
    {
        foreach (['TB' => 1024 * 1024, 'GB' => 1024] as $unit => $factor) {
            if ($megabytes >= $factor) {
                return rtrim(rtrim(number_format($megabytes / $factor, 1, '.', ''), '0'), '.').' '.$unit;
            }
        }

        return $megabytes.' MB';
    }
}
