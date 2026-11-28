<?php

namespace App\Tests\Functional;

use App\Entity\Deaddrop;
use App\Enum\DeaddropSource;
use App\Enum\DeaddropStatus;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ApiTest extends WebTestCase
{
    use FixturesTrait;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testAnonymousVisitorsGetApproximateMarkers(): void
    {
        $deaddrop = $this->createDeaddrop(48.856613, 2.352222);
        $this->createDeaddrop(-33.86, 151.2, 'Far away');

        $markers = $this->getJson('/api/markers?bbox=2,48,3,49');

        self::assertResponseIsSuccessful();
        self::assertSame([[
            'key' => 'd'.$deaddrop->getId(),
            'deaddropId' => $deaddrop->getId(),
            'latitude' => 48.86,
            'longitude' => 2.35,
            'count' => 1,
            'working' => 1,
            'status' => 'working',
            'precise' => false,
            'locked' => false,
        ]], $markers);
    }

    public function testMembersGetExactMarkers(): void
    {
        $this->createDeaddrop(48.856613, 2.352222);
        $this->client->loginUser($this->createUser());

        $markers = $this->getJson('/api/markers?bbox=2,48,3,49');

        self::assertSame(48.856613, $markers[0]['latitude']);
        self::assertTrue($markers[0]['precise']);
    }

    public function testMarkersAcrossTheAntimeridian(): void
    {
        $east = $this->createDeaddrop(0, 179.5, 'East');
        $west = $this->createDeaddrop(0, -179.5, 'West');
        $this->createDeaddrop(0, 0, 'Middle');

        $ids = array_column($this->getJson('/api/markers?bbox=179,-1,181,1'), 'deaddropId');

        sort($ids);
        self::assertSame([$east->getId(), $west->getId()], $ids);
    }

    public function testZoomedOutDropsAreClustered(): void
    {
        $this->createDeaddrop(48.8566, 2.3522, 'Paris 1');
        $this->createDeaddrop(48.8606, 2.3376, 'Paris 2');
        $this->createDeaddrop(48.8530, 2.3499, 'Paris 3');
        $this->createDeaddrop(45.7640, 4.8357, 'Lyon')->setStatus(DeaddropStatus::Dead);
        $this->em()->flush();

        // World view: one cluster for France
        $markers = $this->getJson('/api/markers?bbox=-180,-85,180,85&zoom=3');
        self::assertCount(1, $markers);
        self::assertStringStartsWith('c3:', $markers[0]['key']);
        self::assertSame(4, $markers[0]['count']);
        self::assertSame(3, $markers[0]['working']);
        self::assertArrayNotHasKey('deaddropId', $markers[0]);

        // City view: the Paris drops one by one
        $markers = $this->getJson('/api/markers?bbox=2.3,48.84,2.4,48.87&zoom=15');
        self::assertCount(3, $markers);
        self::assertSame([1, 1, 1], array_column($markers, 'count'));

        // Only Lyon in the box: the cluster containing it is still returned
        $markers = $this->getJson('/api/markers?bbox=4.5,45.5,5,46&zoom=3');
        self::assertSame(4, $markers[0]['count'] ?? null);

        // Far from any drop: nothing
        self::assertSame([], $this->getJson('/api/markers?bbox=-60,-40,-50,-30&zoom=3'));

        // A single drop in its cell is a drop, not a cluster
        $markers = $this->getJson('/api/markers?bbox=4.5,45.5,5,46&zoom=9');
        self::assertSame(1, $markers[0]['count'] ?? null);
        self::assertSame('dead', $markers[0]['status'] ?? null);

        $this->getJson('/api/markers?bbox=-180,-85,180,85&zoom=99');
        self::assertResponseStatusCodeSame(422);
    }

    public function testMarkersRequireAValidBoundingBox(): void
    {
        $this->getJson('/api/markers');
        self::assertResponseStatusCodeSame(422);

        $this->getJson('/api/markers?bbox=1,2,3');
        self::assertResponseStatusCodeSame(422);
    }

    public function testDeaddropHidesMembersOnlyFields(): void
    {
        $deaddrop = $this->createDeaddrop();

        $data = $this->getJson('/api/deaddrops/'.$deaddrop->getId());

        self::assertSame('Pont Neuf', $data['name']);
        self::assertSame(48.86, $data['latitude']);
        self::assertArrayNotHasKey('address', $data);
        self::assertArrayNotHasKey('about', $data);
        self::assertArrayNotHasKey('images', $data);

        $this->client->loginUser($this->createUser());
        $data = $this->getJson('/api/deaddrops/'.$deaddrop->getId());

        self::assertSame('Secret street 1, Paris', $data['address']);
        self::assertSame('Third stone from the left.', $data['about']);
        self::assertSame(48.856613, $data['latitude']);
    }

    public function testAnonymousVisitorsCannotWrite(): void
    {
        $deaddrop = $this->createDeaddrop();

        $this->postJson('/api/deaddrops', ['name' => 'Nope']);
        self::assertResponseStatusCodeSame(401);

        $this->postJson('/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'dead']);
        self::assertResponseStatusCodeSame(401);

        $this->getJson('/api/deaddrops/'.$deaddrop->getId().'/reports');
        self::assertResponseStatusCodeSame(401);

        $this->getJson('/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testMembersCanAddADrop(): void
    {
        $user = $this->createUser();
        $this->client->loginUser($user);

        $data = $this->postJson('/api/deaddrops', [
            'name' => 'Canal wall',
            'type' => 'usb',
            'sizeMb' => 8192,
            'latitude' => 45.75,
            'longitude' => 4.85,
            'countryCode' => 'FR',
            'about' => 'Near the bench.',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('Canal wall', $data['name']);
        self::assertArrayNotHasKey('source', $data);
        self::assertSame('alice', $data['author']);
        self::assertSame('working', $data['status']);

        $deaddrop = $this->em()->find(Deaddrop::class, $data['id']);
        self::assertNotNull($deaddrop);
        self::assertNull($deaddrop->getExternalId());
        self::assertSame(DeaddropSource::Local, $deaddrop->getSource());
    }

    public function testAddingADropIsValidated(): void
    {
        $this->client->loginUser($this->createUser());

        $data = $this->postJson('/api/deaddrops', ['name' => '', 'type' => 'usb', 'latitude' => 120, 'longitude' => 4.85, 'countryCode' => 'XX']);

        self::assertResponseStatusCodeSame(422);
        $paths = array_column($data['violations'], 'propertyPath');
        sort($paths);
        self::assertSame(['countryCode', 'latitude', 'name'], $paths);
    }

    public function testMembersCanSignTheLogbook(): void
    {
        $deaddrop = $this->createDeaddrop();
        $this->client->loginUser($this->createUser());

        $entry = $this->postJson('/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'dead', 'comment' => 'Wall was repainted.']);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('dead', $entry['type']);
        self::assertSame('dead', $entry['status']);
        self::assertSame('alice', $entry['author']);

        self::assertSame(new \DateTimeImmutable('today')->format('Y-m-d'), $entry['visitedOn']);
        self::assertNull($entry['photo']);

        $note = $this->postJson('/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'note', 'comment' => 'Hope someone fixes it.', 'visitedOn' => '2025-03-02']);
        self::assertResponseStatusCodeSame(201);
        self::assertNull($note['status']);
        self::assertSame('2025-03-02', $note['visitedOn']);

        $entries = $this->getJson('/api/deaddrops/'.$deaddrop->getId().'/reports');
        self::assertSame(['dead', 'note'], array_column($entries, 'type'));

        $this->em()->clear();
        self::assertSame(DeaddropStatus::Dead, $this->em()->find(Deaddrop::class, $deaddrop->getId())?->getStatus());
    }

    public function testLogbookEntriesAreValidated(): void
    {
        $deaddrop = $this->createDeaddrop();
        $this->client->loginUser($this->createUser());

        $data = $this->postJson('/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'note']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['comment'], array_column($data['violations'], 'propertyPath'));

        $data = $this->postJson('/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'added']);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(['type'], array_column($data['violations'], 'propertyPath'));
    }

    public function testCrossSiteWritesAreRefused(): void
    {
        $this->client->loginUser($this->createUser());

        $this->postJson('/api/deaddrops', ['name' => 'CSRF'], ['HTTP_SEC_FETCH_SITE' => 'cross-site']);
        self::assertResponseStatusCodeSame(403);

        $this->postJson('/api/deaddrops', ['name' => 'CSRF'], ['HTTP_ORIGIN' => 'https://evil.example']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testMe(): void
    {
        $this->client->loginUser($this->createUser());

        $me = $this->getJson('/api/me');

        self::assertSame('alice', $me['username']);
        self::assertArrayNotHasKey('password', $me);
        self::assertArrayNotHasKey('roles', $me);
    }

    /**
     * @return array<mixed>
     */
    private function getJson(string $uri): array
    {
        $this->client->request('GET', $uri, server: ['HTTP_ACCEPT' => 'application/json']);

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $server
     *
     * @return array<mixed>
     */
    private function postJson(string $uri, array $payload, array $server = []): array
    {
        $this->client->request('POST', $uri, server: $server + ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json'], content: json_encode($payload, \JSON_THROW_ON_ERROR));

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }
}
