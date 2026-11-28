<?php

namespace App\Tests\Functional;

use App\Entity\Deaddrop;
use App\Entity\User;
use App\Enum\DeaddropSource;
use App\Enum\DeaddropState;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ProfileApiTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testMeShowsTheFriendCodeAndCounts(): void
    {
        $alice = $this->createUser('alice');
        $this->ownedDeaddrop($alice, 'Draft wall', DeaddropState::Draft);
        $this->ownedDeaddrop($alice, 'Live wall', DeaddropState::Published);
        $this->loginWithToken();

        $me = $this->api('GET', '/api/me');
        self::assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $me['friendCode']);
        self::assertSame(['draft' => 1, 'published' => 1, 'unpublished' => 0], $me['deaddropCounts']);
        self::assertNull($me['avatarUrl']);

        $me = $this->api('PATCH', '/api/me', ['marketingOptIn' => true]);
        self::assertResponseIsSuccessful();
        self::assertTrue($me['marketingOptIn']);
    }

    public function testTheProfilePhotoIsCroppedAndPublic(): void
    {
        $this->createUser('alice');
        $token = $this->loginWithToken();

        $picture = tempnam(sys_get_temp_dir(), 'avatar').'.png';
        imagepng(imagecreatetruecolor(300, 200), $picture);
        $this->client->request('POST', '/api/me/avatar', files: ['file' => new UploadedFile($picture, 'me.png', 'image/png', test: true)], server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data']);
        self::assertResponseIsSuccessful();
        $me = json_decode((string) $this->client->getResponse()->getContent(), true);

        $path = (string) parse_url($me['avatarUrl'], \PHP_URL_PATH);
        $this->client->request('GET', $path);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'image/webp');
        $file = $this->client->getResponse();
        \assert($file instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse);
        $size = getimagesize($file->getFile()->getPathname());
        self::assertSame([200, 200], [$size[0] ?? null, $size[1] ?? null]);

        $this->api('DELETE', '/api/me/avatar');
        self::assertResponseIsSuccessful();
        $this->client->request('GET', $path);
        self::assertResponseStatusCodeSame(404);
    }

    public function testDraftsStayOffTheMapUntilTheyArePublished(): void
    {
        $alice = $this->createUser('alice');
        $draft = $this->ownedDeaddrop($alice, 'Secret wall', DeaddropState::Draft);
        $this->createUser('bob', 'bob@example.test');

        // Not on the map, not found by others
        $markers = $this->api('GET', '/api/markers?bbox=-180,-90,180,90');
        self::assertNotContains($draft->getId(), array_column($markers, 'deaddropId'));
        $this->loginWithToken('bob');
        $this->api('GET', '/api/deaddrops/'.$draft->getId());
        self::assertResponseStatusCodeSame(404);
        $this->api('PATCH', '/api/deaddrops/'.$draft->getId().'/state', ['state' => 'published']);
        self::assertResponseStatusCodeSame(404);

        // The owner sees it and publishes it
        $this->loginWithToken('alice');
        self::assertSame(['Secret wall'], array_column($this->api('GET', '/api/me/deaddrops?state=draft'), 'name'));
        $view = $this->api('PATCH', '/api/deaddrops/'.$draft->getId().'/state', ['state' => 'published']);
        self::assertResponseIsSuccessful();
        self::assertSame('published', $view['state']);

        $markers = $this->api('GET', '/api/markers?bbox=-180,-90,180,90', token: null);
        self::assertContains($draft->getId(), array_column($markers, 'deaddropId'));

        // A published drop cannot go back to draft
        $this->api('PATCH', '/api/deaddrops/'.$draft->getId().'/state', ['state' => 'unpublished']);
        self::assertResponseIsSuccessful();
        self::assertSame(['Secret wall'], array_column($this->api('GET', '/api/me/deaddrops?state=unpublished'), 'name'));
    }

    public function testSearchAndListOfTheVisibleArea(): void
    {
        $this->createDeaddrop(48.85, 2.35, 'Pont Neuf');
        $this->createDeaddrop(45.76, 4.83, 'Pont Lafayette');
        $this->createUser('alice');
        $this->loginWithToken();

        self::assertSame(['Pont Lafayette', 'Pont Neuf'], array_column($this->api('GET', '/api/deaddrops/search?q=pont'), 'name'));
        self::assertSame(['Pont Neuf'], array_column($this->api('GET', '/api/deaddrops/in-view?bbox=2.2,48.8,2.5,48.9'), 'name'));
    }

    public function testTheLogbookOfTheUserListsEachDropOnce(): void
    {
        $deaddrop = $this->createDeaddrop();
        $this->createUser('alice');
        $this->loginWithToken();

        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'not_found', 'visitedOn' => '2025-01-01']);
        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'found']);

        $logbook = $this->api('GET', '/api/me/logbook');
        self::assertCount(1, $logbook);
        self::assertSame('found', $logbook[0]['lastLogType']);
        self::assertSame(1, $this->api('GET', '/api/me')['foundCount']);
    }

    public function testAPhotoCanBeSentWithALogbookEntry(): void
    {
        $deaddrop = $this->createDeaddrop();
        $this->createUser('alice');
        $token = $this->loginWithToken();

        $picture = tempnam(sys_get_temp_dir(), 'log').'.png';
        imagepng(imagecreatetruecolor(40, 30), $picture);
        $this->client->request('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'found', 'comment' => 'Hello', 'visitedOn' => '2026-01-02'], ['photo' => new UploadedFile($picture, 'p.png', 'image/png', test: true)], ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data']);

        self::assertResponseStatusCodeSame(201);
        $entry = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertSame('2026-01-02', $entry['visitedOn']);
        self::assertNotNull($entry['photo']);

        // Pictures open with the token too
        $this->client->request('GET', (string) parse_url($entry['photo'], \PHP_URL_PATH), server: ['HTTP_AUTHORIZATION' => 'Bearer '.$token]);
        self::assertResponseIsSuccessful();
    }

    public function testDeletingTheAccountKeepsTheDropsWithoutTheName(): void
    {
        $alice = $this->createUser('alice');
        $deaddrop = $this->ownedDeaddrop($alice, 'Wall', DeaddropState::Published);
        $this->loginWithToken();

        $this->api('DELETE', '/api/me');
        self::assertResponseStatusCodeSame(204);

        $this->em()->clear();
        self::assertNull($this->em()->getRepository(User::class)->findOneBy(['username' => 'alice']));
        self::assertNull($this->em()->find(Deaddrop::class, $deaddrop->getId())?->getAuthor());
        $this->api('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    private function ownedDeaddrop(User $owner, string $name, DeaddropState $state): Deaddrop
    {
        $deaddrop = $this->createDeaddrop(name: $name)->setSource(DeaddropSource::Local)->setAuthor($owner)->setState($state);
        $this->em()->flush();

        return $deaddrop;
    }
}
