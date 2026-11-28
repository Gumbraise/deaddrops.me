<?php

namespace App\Seo;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Builds the metadata of the pages (titles, descriptions, Open Graph, schema.org) with absolute URLs.
 *
 * Wording: the site speaks to people who love exploring, outdoor hunts and hidden things, without naming other services.
 */
final readonly class Seo
{
    public const string SITE_NAME = 'deaddrops.me';
    public const string TAGLINE = 'The map of USB dead drops: hidden, offline, anonymous file sharing in public space';
    public const string DEFAULT_DESCRIPTION = 'Find USB dead drops near you: USB sticks hidden in walls that anyone can plug into to share files offline and anonymously. Explore the world map, hunt them down, report if they still work and hide your own.';

    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    /**
     * @param list<array<string, mixed>> $jsonLd
     */
    public function page(string $title, string $description, string $route, array $routeParameters = [], string $image = 'home', ?string $imageAlt = null, string $type = 'website', array $jsonLd = []): PageMeta
    {
        return new PageMeta(
            title: $title,
            description: $description,
            canonical: $this->url($route, $routeParameters),
            image: $this->url('app_og_image', ['slug' => $image]),
            imageAlt: $imageAlt ?? $title,
            type: $type,
            jsonLd: $jsonLd,
        );
    }

    public function home(): PageMeta
    {
        return $this->page(
            title: 'deaddrops.me — Find USB dead drops near you',
            description: self::DEFAULT_DESCRIPTION,
            route: 'app_home',
            imageAlt: 'deaddrops.me — the world map of USB dead drops',
            jsonLd: [$this->webApplication()],
        );
    }

    /**
     * Schema.org objects describing the site, added to every page.
     *
     * @return list<array<string, mixed>>
     */
    public function siteGraph(): array
    {
        $home = $this->url('app_home');

        return [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => self::SITE_NAME,
                'alternateName' => ['deaddrops', 'Dead drops map'],
                'url' => $home,
                'description' => self::DEFAULT_DESCRIPTION,
                'inLanguage' => 'en',
                'publisher' => ['@id' => $home.'#organization'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                '@id' => $home.'#organization',
                'name' => self::SITE_NAME,
                'url' => $home,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $this->absolute('/icons/icon-512.png'),
                    'width' => 512,
                    'height' => 512,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function webApplication(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebApplication',
            'name' => self::SITE_NAME,
            'url' => $this->url('app_home'),
            'description' => self::DEFAULT_DESCRIPTION,
            'applicationCategory' => 'TravelApplication',
            'operatingSystem' => 'Any',
            'browserRequirements' => 'Requires JavaScript',
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
            'featureList' => [
                'World map of USB dead drops',
                'Status reports from people who found them',
                'Add your own dead drop',
                'City search',
            ],
        ];
    }

    /**
     * @param list<array{string, string}> $items name and absolute URL, from the home page to the current page
     *
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                static fn (int $index, array $item): array => ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $item[0], 'item' => $item[1]],
                array_keys($items),
                $items,
            ),
        ];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function url(string $route, array $parameters = []): string
    {
        return $this->urlGenerator->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function absolute(string $path): string
    {
        return rtrim($this->urlGenerator->generate('app_home', [], UrlGeneratorInterface::ABSOLUTE_URL), '/').$path;
    }
}
