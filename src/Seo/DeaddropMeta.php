<?php

namespace App\Seo;

use App\Deaddrop\LocationPrecision;
use App\Entity\Deaddrop;
use Symfony\Component\Intl\Countries;

/**
 * Metadata of a drop page. Only public information: no address, no hints, positions rounded to about 1 km.
 */
final readonly class DeaddropMeta
{
    public function __construct(private Seo $seo)
    {
    }

    public function create(Deaddrop $deaddrop): PageMeta
    {
        $id = (int) $deaddrop->getId();
        $code = $deaddrop->getCountryCode();
        $country = null !== $code && Countries::exists($code) ? Countries::getName($code, 'en') : null;
        $capacity = null !== $deaddrop->getSizeMb() ? self::capacity($deaddrop->getSizeMb()) : null;
        $url = $this->seo->url('app_deaddrop_show', ['id' => $id]);

        $what = $deaddrop->getType()->label().(null !== $capacity ? ' of '.$capacity : '');
        $where = null !== $country ? ' hidden in '.$country : ' hidden in public space';
        $description = \sprintf(
            '%s%s since %s. Status: %s. Find it on the deaddrops.me map, read the hints and report whether it still works.',
            $what,
            $where,
            $deaddrop->getCreatedAt()->format('Y'),
            mb_strtolower($deaddrop->getStatus()->label()),
        );

        $breadcrumbs = [['Map', $this->seo->url('app_home')]];
        if (null !== $country) {
            $breadcrumbs[] = ['Countries', $this->seo->url('app_countries')];
            $breadcrumbs[] = [$country, $this->seo->url('app_country', ['code' => strtolower((string) $code)])];
        }
        $breadcrumbs[] = [$deaddrop->getName(), $url];

        $image = $this->seo->url('app_og_image', ['slug' => 'drop-'.$id]);

        return $this->seo->page(
            title: \sprintf('%s — USB dead drop%s — deaddrops.me', $deaddrop->getName(), null !== $country ? ' in '.$country : ''),
            description: $description,
            route: 'app_deaddrop_show',
            routeParameters: ['id' => $id],
            image: 'drop-'.$id,
            imageAlt: \sprintf('%s, a USB dead drop%s', $deaddrop->getName(), null !== $country ? ' in '.$country : ''),
            type: 'article',
            jsonLd: [
                array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'Place',
                    '@id' => $url.'#place',
                    'name' => $deaddrop->getName(),
                    'description' => $description,
                    'url' => $url,
                    'image' => $image,
                    'geo' => [
                        '@type' => 'GeoCoordinates',
                        'latitude' => LocationPrecision::approximate($deaddrop->getLatitude()),
                        'longitude' => LocationPrecision::approximate($deaddrop->getLongitude()),
                    ],
                    'address' => null !== $code ? ['@type' => 'PostalAddress', 'addressCountry' => $code] : null,
                    'isAccessibleForFree' => true,
                    'publicAccess' => true,
                    'additionalProperty' => array_values(array_filter([
                        ['@type' => 'PropertyValue', 'name' => 'Type', 'value' => $deaddrop->getType()->label()],
                        null !== $capacity ? ['@type' => 'PropertyValue', 'name' => 'Capacity', 'value' => $capacity] : null,
                        ['@type' => 'PropertyValue', 'name' => 'Status', 'value' => $deaddrop->getStatus()->label()],
                        ['@type' => 'PropertyValue', 'name' => 'Hidden since', 'value' => $deaddrop->getCreatedAt()->format('Y-m-d')],
                    ])),
                ], static fn (mixed $value): bool => null !== $value),
                $this->seo->breadcrumbs($breadcrumbs),
            ],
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
