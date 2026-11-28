<?php

namespace App\Tests\Functional;

use App\Geo\PlaceSearch;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PlaceSearchTest extends WebTestCase
{
    private KernelBrowser $client;
    /** @var list<string> */
    private array $requested = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testSearchesPlaces(): void
    {
        $this->fakeOpenMeteo(new MockResponse((string) json_encode(['results' => [
            ['id' => 2996944, 'name' => 'Lyon', 'latitude' => 45.74846, 'longitude' => 4.84671, 'feature_code' => 'PPLA', 'country_code' => 'FR', 'country' => 'France', 'admin1' => 'Auvergne-Rhône-Alpes', 'population' => 522969],
            ['id' => 3017382, 'name' => 'France', 'latitude' => 46.0, 'longitude' => 2.0, 'feature_code' => 'PCLI', 'country_code' => 'FR', 'country' => 'France'],
            ['id' => 1, 'name' => 'Broken row without coordinates'],
        ]])));

        $places = $this->search('  Lyon ');

        self::assertResponseIsSuccessful();
        self::assertSame([
            ['id' => 2996944, 'name' => 'Lyon', 'latitude' => 45.74846, 'longitude' => 4.84671, 'region' => 'Auvergne-Rhône-Alpes', 'country' => 'France', 'countryCode' => 'FR', 'zoom' => 12],
            ['id' => 3017382, 'name' => 'France', 'latitude' => 46.0, 'longitude' => 2.0, 'country' => 'France', 'countryCode' => 'FR', 'zoom' => 5],
        ], $places);
        self::assertStringContainsString('name=Lyon', $this->requested[0]);
        self::assertStringContainsString('language=en', $this->requested[0]);

    }

    public function testResultsAreCached(): void
    {
        $this->fakeOpenMeteo(new MockResponse('{"results":[{"id":1,"name":"Lyon","latitude":45.7,"longitude":4.8}]}'));
        $search = static::getContainer()->get(PlaceSearch::class);

        $search->search('Lyon');
        $search->search('  lyon ');

        self::assertCount(1, $this->requested);
    }

    public function testNoResult(): void
    {
        $this->fakeOpenMeteo(new MockResponse('{"generationtime_ms":0.1}'));

        self::assertSame([], $this->search('zzzzqqq'));
        self::assertResponseIsSuccessful();
    }

    public function testOpenMeteoDownGivesA503(): void
    {
        $this->fakeOpenMeteo(new MockResponse('oops', ['http_code' => 500]));

        $this->search('Lyon');

        self::assertResponseStatusCodeSame(503);
    }

    public function testTheQueryIsValidated(): void
    {
        $this->fakeOpenMeteo(new MockResponse('{}'));

        $this->search('a');
        self::assertResponseStatusCodeSame(422);

        $this->client->request('GET', '/api/places?q=Lyon&language=french', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(422);

        self::assertSame([], $this->requested);
    }

    private function fakeOpenMeteo(MockResponse $response): void
    {
        static::getContainer()->set('open_meteo_geocoding.client', new MockHttpClient(function (string $method, string $url) use ($response): MockResponse {
            $this->requested[] = $url;

            return $response;
        }, 'https://geocoding-api.open-meteo.com/v1/'));
    }

    /**
     * @return array<mixed>
     */
    private function search(string $query): array
    {
        $this->client->request('GET', '/api/places?'.http_build_query(['q' => $query]), server: ['HTTP_ACCEPT' => 'application/json']);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }
}
