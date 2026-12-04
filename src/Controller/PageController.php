<?php

namespace App\Controller;

use App\Content\ContentRepository;
use App\Repository\DeaddropRepository;
use App\Seo\Seo;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Editorial pages: they explain dead drops to newcomers and give search engines and AI assistants real content.
 */
final class PageController extends AbstractController
{
    public function __construct(
        private readonly Seo $seo,
        private readonly ContentRepository $content,
        private readonly DeaddropRepository $deaddropRepository,
    ) {
    }

    #[Route('/about', name: 'app_about', methods: ['GET'])]
    public function about(): Response
    {
        $faq = $this->content->faq();
        $stats = $this->deaddropRepository->statistics();
        $meta = $this->seo->page(
            title: 'What is a USB dead drop? The offline file-sharing treasure hunt — deaddrops.me',
            description: \sprintf('USB dead drops are USB sticks hidden in walls that anyone can plug into to share files offline and anonymously. Learn how they work, how to find the %s drops on the map and how to stay safe.', number_format($stats['total'])),
            route: 'app_about',
            image: 'about',
            type: 'article',
            jsonLd: [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => array_map(static fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item['question'],
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                    ], $faq),
                ],
                $this->seo->breadcrumbs([['Map', $this->seo->url('app_home')], ['What is a dead drop?', $this->seo->url('app_about')]]),
            ],
        );

        return $this->render('page/about.html.twig', [
            'meta' => $meta,
            'body' => $this->content->markdown('about'),
            'faq' => $faq,
            'stats' => $stats,
        ]);
    }

    #[Route('/terms', name: 'app_terms', methods: ['GET'])]
    public function terms(): Response
    {
        return $this->legal('app_terms', 'terms', 'Terms of use', 'The rules for using deaddrops.me, its API and its mobile apps: your account, your safety around USB devices, what you can publish and our responsibilities.');
    }

    #[Route('/privacy', name: 'app_privacy', methods: ['GET'])]
    public function privacy(): Response
    {
        return $this->legal('app_privacy', 'privacy', 'Privacy policy', 'What personal data deaddrops.me collects, why, who sees it, how long it is kept and how to exercise your rights. Your location is only sent to us when you sort drops by distance.');
    }

    #[Route('/guide', name: 'app_guide', methods: ['GET'])]
    public function guide(): Response
    {
        $howTo = $this->content->howTo();
        $jsonLd = array_map(fn (array $guide): array => array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => $guide['name'],
            'description' => $guide['description'],
            'totalTime' => $guide['totalTime'],
            'supply' => array_map(static fn (string $name): array => ['@type' => 'HowToSupply', 'name' => $name], $guide['supplies'] ?? []),
            'tool' => array_map(static fn (string $name): array => ['@type' => 'HowToTool', 'name' => $name], $guide['tools'] ?? []),
            'step' => array_map(fn (int $i, array $step): array => [
                '@type' => 'HowToStep',
                'position' => $i + 1,
                'name' => $step['name'],
                'text' => $step['text'],
                'url' => $this->seo->url('app_guide').'#'.$guide['id'].'-'.($i + 1),
            ], array_keys($guide['steps']), $guide['steps']),
        ]), $howTo['guides']);
        $jsonLd[] = $this->seo->breadcrumbs([['Map', $this->seo->url('app_home')], ['Guide', $this->seo->url('app_guide')]]);

        $meta = $this->seo->page(
            title: 'How to find, use and hide a USB dead drop — deaddrops.me',
            description: 'A step-by-step guide to hunting USB dead drops near you, plugging in safely, sharing files anonymously and hiding your own dead drop in a wall.',
            route: 'app_guide',
            image: 'guide',
            type: 'article',
            jsonLd: $jsonLd,
        );

        return $this->render('page/guide.html.twig', [
            'meta' => $meta,
            'howTo' => $howTo,
            'body' => $this->content->markdown('guide'),
        ]);
    }

    #[Route('/countries', name: 'app_countries', methods: ['GET'])]
    public function countries(): Response
    {
        $countries = $this->withNames($this->deaddropRepository->countByCountry());
        $stats = $this->deaddropRepository->statistics();

        $meta = $this->seo->page(
            title: \sprintf('USB dead drops by country — %s drops in %d countries — deaddrops.me', number_format($stats['total']), $stats['countries']),
            description: \sprintf('Browse the %s USB dead drops hidden in %d countries, from the busiest cities to quiet villages, and find the ones near you.', number_format($stats['total']), $stats['countries']),
            route: 'app_countries',
            image: 'countries',
            jsonLd: [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => 'USB dead drops by country',
                    'url' => $this->seo->url('app_countries'),
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'numberOfItems' => \count($countries),
                        'itemListElement' => array_map(fn (int $i, array $country): array => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'name' => 'USB dead drops in '.$country['name'],
                            'url' => $this->seo->url('app_country', ['code' => strtolower($country['countryCode'])]),
                        ], array_keys($countries), $countries),
                    ],
                ],
                $this->seo->breadcrumbs([['Map', $this->seo->url('app_home')], ['Countries', $this->seo->url('app_countries')]]),
            ],
        );

        return $this->render('page/countries.html.twig', [
            'meta' => $meta,
            'countries' => $countries,
            'stats' => $stats,
        ]);
    }

    #[Route('/countries/{code}', name: 'app_country', requirements: ['code' => '[a-zA-Z]{2}'], methods: ['GET'])]
    public function country(string $code): Response
    {
        if (strtolower($code) !== $code) {
            return $this->redirectToRoute('app_country', ['code' => strtolower($code)], Response::HTTP_MOVED_PERMANENTLY);
        }

        $countryCode = strtoupper($code);
        $summary = null;
        foreach ($this->deaddropRepository->countByCountry() as $row) {
            if ($row['countryCode'] === $countryCode) {
                $summary = $row;
                break;
            }
        }
        if (null === $summary || !Countries::exists($countryCode)) {
            throw $this->createNotFoundException('No dead drop in this country yet.');
        }

        $name = Countries::getName($countryCode, 'en');
        $drops = $this->deaddropRepository->findPublicByCountry($countryCode);
        $url = $this->seo->url('app_country', ['code' => $code]);

        $meta = $this->seo->page(
            title: \sprintf('USB dead drops in %s — %d hidden %s — deaddrops.me', $name, $summary['total'], 1 === $summary['total'] ? 'drop' : 'drops'),
            description: \sprintf('%d USB dead drops are hidden in %s, %d of them confirmed working. Find them on the map, read the hints and go on an offline file-sharing hunt.', $summary['total'], $name, $summary['working']),
            route: 'app_country',
            routeParameters: ['code' => $code],
            image: 'country-'.$code,
            imageAlt: 'Map of the USB dead drops in '.$name,
            jsonLd: [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CollectionPage',
                    'name' => 'USB dead drops in '.$name,
                    'url' => $url,
                    'about' => ['@type' => 'Country', 'name' => $name, 'identifier' => $countryCode],
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'numberOfItems' => \count($drops),
                        'itemListElement' => array_map(fn (int $i, array $drop): array => [
                            '@type' => 'ListItem',
                            'position' => $i + 1,
                            'name' => $drop['name'],
                            'url' => $this->seo->url('app_deaddrop_show', ['id' => $drop['id']]),
                        ], array_keys(\array_slice($drops, 0, 100)), \array_slice($drops, 0, 100)),
                    ],
                ],
                $this->seo->breadcrumbs([
                    ['Map', $this->seo->url('app_home')],
                    ['Countries', $this->seo->url('app_countries')],
                    [$name, $url],
                ]),
            ],
        );

        return $this->render('page/country.html.twig', [
            'meta' => $meta,
            'country' => $summary + ['name' => $name],
            'drops' => $drops,
        ]);
    }

    /**
     * @param list<array{countryCode: string, total: int, working: int, latitude: float, longitude: float, lastUpdate: string}> $rows
     *
     * @return list<array{countryCode: string, total: int, working: int, latitude: float, longitude: float, lastUpdate: string, name: string}>
     */
    private function withNames(array $rows): array
    {
        return array_values(array_map(
            static fn (array $row): array => $row + ['name' => Countries::getName($row['countryCode'], 'en')],
            array_filter($rows, static fn (array $row): bool => Countries::exists($row['countryCode'])),
        ));
    }


    private function legal(string $route, string $content, string $title, string $description): Response
    {
        $meta = $this->seo->page(
            title: $title.' — deaddrops.me',
            description: $description,
            route: $route,
            jsonLd: [$this->seo->breadcrumbs([['Map', $this->seo->url('app_home')], [$title, $this->seo->url($route)]])],
        );

        return $this->render('page/legal.html.twig', [
            'meta' => $meta,
            'title' => $title,
            'body' => $this->content->markdown($content),
        ]);
    }
}
