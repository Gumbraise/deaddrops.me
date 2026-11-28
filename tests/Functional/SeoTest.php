<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class SeoTest extends WebTestCase
{
    use FixturesTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testRobotsTxtPointsToTheSitemap(): void
    {
        $this->client->request('GET', '/robots.txt');

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'text/plain; charset=UTF-8');
        $robots = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('User-agent: *', $robots);
        self::assertStringContainsString('Disallow: /api/', $robots);
        self::assertStringContainsString('Sitemap: http://localhost/sitemap.xml', $robots);
    }

    public function testSitemapListsPagesCountriesAndDrops(): void
    {
        $drop = $this->createDeaddrop();

        $this->client->request('GET', '/sitemap.xml');

        self::assertResponseIsSuccessful();
        $xml = new \SimpleXMLElement((string) $this->client->getResponse()->getContent());
        $urls = array_map('strval', $xml->xpath('//*[local-name()="loc"]') ?: []);
        foreach (['/', '/about', '/guide', '/countries', '/countries/fr', '/d/'.$drop->getId()] as $path) {
            self::assertContains('http://localhost'.$path, $urls);
        }
    }

    public function testLlmsTxtSummarisesTheSite(): void
    {
        $this->createDeaddrop();

        $this->client->request('GET', '/llms.txt');
        $llms = (string) $this->client->getResponse()->getContent();
        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('# deaddrops.me', $llms);
        self::assertStringContainsString('1 dead drops listed in 1 countries', $llms);
        self::assertStringContainsString('[France](http://localhost/countries/fr)', $llms);

        $this->client->request('GET', '/llms-full.txt');
        $full = (string) $this->client->getResponse()->getContent();
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('## How to hide your own USB dead drop', $full);
        self::assertStringContainsString('## Is it safe to plug into a dead drop?', $full);
    }

    public function testADropPageIsIndexableWithoutJavascript(): void
    {
        $drop = $this->createDeaddrop();

        $crawler = $this->client->request('GET', '/d/'.$drop->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('title', 'Pont Neuf — USB dead drop in France');
        self::assertSelectorTextContains('turbo-frame#drawer h1', 'Pont Neuf');
        self::assertSame('http://localhost/d/'.$drop->getId(), $crawler->filter('link[rel=canonical]')->attr('href'));
        self::assertSame('http://localhost/og/drop-'.$drop->getId().'.png', $crawler->filter('meta[property="og:image"]')->attr('content'));
        self::assertStringContainsString('index, follow', (string) $crawler->filter('meta[name=robots]')->attr('content'));

        $place = $this->jsonLd($crawler->filter('script[type="application/ld+json"]')->each(static fn ($node) => $node->text()), 'Place');
        self::assertSame('Pont Neuf', $place['name']);
        // Public data only: rounded position, no address
        self::assertSame(48.86, $place['geo']['latitude']);
        self::assertStringNotContainsString('Secret street', (string) $this->client->getResponse()->getContent());
    }

    public function testContentPagesHaveStructuredData(): void
    {
        $this->createDeaddrop();

        $crawler = $this->client->request('GET', '/about');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'What is a USB dead drop?');
        $faq = $this->jsonLd($crawler->filter('script[type="application/ld+json"]')->each(static fn ($node) => $node->text()), 'FAQPage');
        self::assertGreaterThanOrEqual(5, \count($faq['mainEntity']));

        $crawler = $this->client->request('GET', '/guide');
        self::assertResponseIsSuccessful();
        $howTo = $this->jsonLd($crawler->filter('script[type="application/ld+json"]')->each(static fn ($node) => $node->text()), 'HowTo');
        self::assertNotEmpty($howTo['step']);

        $this->client->request('GET', '/countries');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'France');
    }

    public function testCountryPages(): void
    {
        $drop = $this->createDeaddrop();

        $this->client->request('GET', '/countries/fr');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'USB dead drops in France');
        self::assertSelectorExists('a[href="/d/'.$drop->getId().'"]');
        self::assertSelectorExists('a[href*="lat="][href*="lng="]');

        $this->client->request('GET', '/countries/FR');
        self::assertResponseRedirects('/countries/fr', 301);

        $this->client->request('GET', '/countries/de');
        self::assertResponseStatusCodeSame(404);
    }

    public function testOpenGraphImages(): void
    {
        $drop = $this->createDeaddrop();

        foreach (['home', 'about', 'guide', 'countries', 'country-fr', 'drop-'.$drop->getId()] as $slug) {
            $this->client->request('GET', '/og/'.$slug.'.png');
            self::assertResponseIsSuccessful($slug);
            self::assertResponseHeaderSame('Content-Type', 'image/png');
            $response = $this->client->getResponse();
            self::assertInstanceOf(BinaryFileResponse::class, $response);
            $size = getimagesize($response->getFile()->getPathname());
            self::assertSame([1200, 630], [$size[0] ?? null, $size[1] ?? null], $slug);
        }

        $this->client->request('GET', '/og/drop-999999.png');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAuthPagesAreNotIndexed(): void
    {
        $crawler = $this->client->request('GET', '/login');

        self::assertSame('noindex, follow', $crawler->filter('meta[name=robots]')->attr('content'));
        self::assertSelectorTextContains('title', 'Log in — deaddrops.me');
    }

    public function testTheMapCanOpenOnAPosition(): void
    {
        $this->client->request('GET', '/?lat=48.85&lng=2.35&zoom=9');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('main[data-deaddrop-map-restore-view-value="false"]');

        $this->client->request('GET', '/?lat=123&lng=2.35');
        self::assertResponseStatusCodeSame(404);
    }

    /**
     * @param list<string> $scripts
     *
     * @return array<string, mixed>
     */
    private function jsonLd(array $scripts, string $type): array
    {
        foreach ($scripts as $script) {
            $data = json_decode($script, true, flags: \JSON_THROW_ON_ERROR);
            if (($data['@type'] ?? null) === $type) {
                return $data;
            }
        }

        self::fail(\sprintf('No %s in the JSON-LD of the page.', $type));
    }
}
