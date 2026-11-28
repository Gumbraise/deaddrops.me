<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class MessagingApiTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testMembersWriteToEachOtherLive(): void
    {
        $this->createUser('alice');
        $bob = $this->createUser('bob', 'bob@example.test');

        $alice = $this->loginWithToken('alice');
        $conversation = $this->api('POST', '/api/conversations', ['username' => 'bob']);
        self::assertResponseIsSuccessful();
        self::assertSame('bob', $conversation['with']['username']);
        // Empty conversations are not listed
        self::assertSame([], $this->api('GET', '/api/conversations'));

        $message = $this->api('POST', '/api/conversations/'.$conversation['id'].'/messages', ['body' => 'Found your drop!']);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('alice', $message['sender']);

        // Both are told live, each on their own private topic
        $updates = $this->queuedUpdates();
        self::assertCount(2, $updates);
        self::assertContains('https://deaddrops.me/users/'.$bob->getId(), array_merge(...array_map(static fn (Update $u): array => $u->getTopics(), $updates)));
        self::assertTrue($updates[0]->isPrivate());
        self::assertSame('Found your drop!', json_decode($updates[0]->getData(), true)['message']['body']);

        $bobToken = $this->loginWithToken('bob');
        $list = $this->api('GET', '/api/conversations');
        self::assertSame(1, $list[0]['unreadCount']);
        self::assertSame('Found your drop!', $list[0]['lastMessage']['body']);

        $this->api('POST', '/api/conversations/'.$conversation['id'].'/read');
        self::assertResponseStatusCodeSame(204);
        self::assertSame(0, $this->api('GET', '/api/conversations')[0]['unreadCount']);

        $this->api('POST', '/api/conversations/'.$conversation['id'].'/messages', ['body' => 'Thanks!']);
        $messages = $this->api('GET', '/api/conversations/'.$conversation['id'].'/messages', token: $alice);
        self::assertSame(['Thanks!', 'Found your drop!'], array_column($messages, 'body'));
        self::assertNotNull($messages[1]['readAt']);
        self::assertSame(['Found your drop!'], array_column($this->api('GET', '/api/conversations/'.$conversation['id'].'/messages?before='.$messages[0]['id'], token: $alice), 'body'));
        unset($bobToken);
    }

    public function testOthersCannotReadAConversation(): void
    {
        $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');
        $this->createUser('eve', 'eve@example.test');

        $this->loginWithToken('alice');
        $id = $this->api('POST', '/api/conversations', ['username' => 'bob'])['id'];
        $message = $this->api('POST', '/api/conversations/'.$id.'/messages', ['body' => 'Secret']);

        $this->loginWithToken('eve');
        $this->api('GET', '/api/conversations/'.$id.'/messages');
        self::assertResponseStatusCodeSame(404);
        $this->api('POST', '/api/conversations/'.$id.'/messages', ['body' => 'Hi']);
        self::assertResponseStatusCodeSame(404);

        $this->api('POST', '/api/conversations', ['username' => 'eve']);
        self::assertResponseStatusCodeSame(409);
        unset($message);
    }

    public function testPhotosAreOnlyShownToTheConversation(): void
    {
        $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');
        $this->createUser('eve', 'eve@example.test');

        $token = $this->loginWithToken('alice');
        $id = $this->api('POST', '/api/conversations', ['username' => 'bob'])['id'];
        $picture = tempnam(sys_get_temp_dir(), 'msg').'.png';
        imagepng(imagecreatetruecolor(40, 30), $picture);
        $this->client->request('POST', '/api/conversations/'.$id.'/messages', [], ['photo' => new UploadedFile($picture, 'p.png', 'image/png', test: true)], ['HTTP_AUTHORIZATION' => 'Bearer '.$token, 'HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'multipart/form-data']);
        self::assertResponseStatusCodeSame(201);
        $path = (string) parse_url(json_decode((string) $this->client->getResponse()->getContent(), true)['photoUrl'], \PHP_URL_PATH);

        $this->client->request('GET', $path, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->loginWithToken('bob')]);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', $path, server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->loginWithToken('eve')]);
        self::assertResponseStatusCodeSame(404);

        // An empty message is refused
        $this->api('POST', '/api/conversations/'.$id.'/messages', ['body' => '  '], token: $token);
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheRealtimeTokenOnlyOpensTheOwnTopic(): void
    {
        $alice = $this->createUser('alice');
        $this->loginWithToken();

        $data = $this->api('GET', '/api/realtime/token');
        self::assertResponseIsSuccessful();
        self::assertSame('https://deaddrops.me/users/'.$alice->getId(), $data['topic']);
        self::assertStringEndsWith('/.well-known/mercure', $data['hubUrl']);

        $claims = json_decode(base64_decode(strtr(explode('.', $data['token'])[1], '-_', '+/')), true);
        self::assertStringContainsString($data['topic'], json_encode($claims, \JSON_UNESCAPED_SLASHES));
        self::assertStringNotContainsString('publish', json_encode($claims));
    }

    public function testFriendRequestsArePushedLive(): void
    {
        $this->createUser('alice');
        $bob = $this->createUser('bob', 'bob@example.test');

        $this->loginWithToken('alice');
        $this->api('POST', '/api/friend-requests', ['username' => 'bob']);

        $updates = $this->queuedUpdates();
        self::assertCount(1, $updates);
        self::assertSame(['https://deaddrops.me/users/'.$bob->getId()], $updates[0]->getTopics());
        self::assertSame('friend_request', json_decode($updates[0]->getData(), true)['type']);
    }

    /**
     * @return list<Update>
     */
    private function queuedUpdates(): array
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return array_values(array_filter(array_map(static fn ($envelope) => $envelope->getMessage(), $transport->getSent()), static fn ($m): bool => $m instanceof Update));
    }
}
