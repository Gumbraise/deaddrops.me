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
 * Files for crawlers: robots.txt, sitemap.xml, and llms.txt / llms-full.txt for AI assistants (https://llmstxt.org).
 */
final class SeoController extends AbstractController
{
    private const int CACHE_SECONDS = 3600;

    public function __construct(
        private readonly DeaddropRepository $deaddropRepository,
        private readonly ContentRepository $content,
        private readonly Seo $seo,
    ) {
    }

    #[Route('/robots.txt', name: 'app_robots_txt', methods: ['GET'], format: 'txt')]
    public function robots(): Response
    {
        return $this->text($this->renderView('seo/robots.txt.twig'), 'text/plain');
    }

    #[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'], format: 'xml')]
    public function sitemap(): Response
    {
        $countries = array_values(array_filter(
            $this->deaddropRepository->countByCountry(),
            static fn (array $row): bool => Countries::exists($row['countryCode']),
        ));

        return $this->text($this->renderView('seo/sitemap.xml.twig', [
            'countries' => $countries,
            'deaddrops' => $this->deaddropRepository->findSitemapEntries(),
            'lastUpdate' => max(array_column($countries, 'lastUpdate') ?: [date('Y-m-d H:i:s')]),
        ]), 'application/xml');
    }

    #[Route('/llms.txt', name: 'app_llms_txt', methods: ['GET'], format: 'txt')]
    public function llms(): Response
    {
        return $this->text($this->renderView('seo/llms.txt.twig', $this->llmsContext()), 'text/plain');
    }

    #[Route('/llms-full.txt', name: 'app_llms_full_txt', methods: ['GET'], format: 'txt')]
    public function llmsFull(): Response
    {
        return $this->text($this->renderView('seo/llms-full.txt.twig', $this->llmsContext() + [
            'about' => $this->content->markdown('about'),
            'guide' => $this->content->markdown('guide'),
            'howTo' => $this->content->howTo(),
            'faq' => $this->content->faq(),
        ]), 'text/plain');
    }

    /**
     * @return array<string, mixed>
     */
    private function llmsContext(): array
    {
        $countries = array_values(array_filter(
            $this->deaddropRepository->countByCountry(),
            static fn (array $row): bool => Countries::exists($row['countryCode']),
        ));

        return [
            'stats' => $this->deaddropRepository->statistics(),
            'countries' => array_map(static fn (array $row): array => $row + ['name' => Countries::getName($row['countryCode'], 'en')], $countries),
            'description' => Seo::DEFAULT_DESCRIPTION,
        ];
    }

    private function text(string $content, string $type): Response
    {
        $response = new Response($content, Response::HTTP_OK, ['Content-Type' => $type.'; charset=UTF-8']);
        $response->setPublic();
        $response->setMaxAge(self::CACHE_SECONDS);
        $response->setSharedMaxAge(self::CACHE_SECONDS);

        return $response;
    }
}
