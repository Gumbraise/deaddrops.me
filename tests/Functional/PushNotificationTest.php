<?php

namespace App\Tests\Functional;

use App\Entity\PushDevice;
use App\Enum\DeaddropSource;
use App\Push\SendPushNotification;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class PushNotificationTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testAPhoneIsRegisteredOnceAndMovesWithTheAccount(): void
    {
        $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');

        $this->loginWithToken('alice');
        $this->api('POST', '/api/me/devices', ['token' => 'fcm-token-1', 'platform' => 'ios']);
        self::assertResponseStatusCodeSame(204);
        $this->api('POST', '/api/me/devices', ['token' => 'fcm-token-1', 'platform' => 'ios']);

        // Bob logs in on the same phone
        $this->loginWithToken('bob');
        $this->api('POST', '/api/me/devices', ['token' => 'fcm-token-1', 'platform' => 'ios']);

        $devices = $this->em()->getRepository(PushDevice::class)->findAll();
        self::assertCount(1, $devices);
        self::assertSame('bob', $devices[0]->getUser()->getUsername());

        $this->api('POST', '/api/me/devices/unregister', ['token' => 'fcm-token-1', 'platform' => 'ios']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->em()->getRepository(PushDevice::class)->findAll());
    }

    public function testMessagesFriendsAndLogbooksReachThePhone(): void
    {
        $alice = $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');
        $deaddrop = $this->createDeaddrop(name: 'Canal wall')->setSource(DeaddropSource::Local)->setAuthor($alice);
        $this->em()->flush();

        $this->loginWithToken('alice');
        $this->api('POST', '/api/me/devices', ['token' => 'alice-phone', 'platform' => 'android']);

        // The queue is emptied between two requests: check after each one
        $this->loginWithToken('bob');
        $this->api('POST', '/api/friend-requests', ['username' => 'alice']);
        $pushes = $this->queuedPushes();
        self::assertSame(['alice-phone'], array_column($pushes, 'token'));
        self::assertSame('New friend request', $pushes[0]->title);

        $conversation = $this->api('POST', '/api/conversations', ['username' => 'alice']);
        $this->api('POST', '/api/conversations/'.$conversation['id'].'/messages', ['body' => 'See you at the drop']);
        $pushes = $this->queuedPushes();
        self::assertSame('@bob', $pushes[0]->title);
        self::assertSame('See you at the drop', $pushes[0]->body);
        self::assertSame('deaddrops://chat/'.$conversation['id'], $pushes[0]->data['url']);

        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'found', 'comment' => 'Works!']);
        $pushes = $this->queuedPushes();
        self::assertSame('Canal wall', $pushes[0]->title);
        self::assertSame('@bob found your drop. “Works!”', $pushes[0]->body);
    }

    public function testNobodyIsNotifiedOfTheirOwnActions(): void
    {
        $alice = $this->createUser('alice');
        $deaddrop = $this->createDeaddrop()->setSource(DeaddropSource::Local)->setAuthor($alice);
        $this->em()->flush();

        $this->loginWithToken('alice');
        $this->api('POST', '/api/me/devices', ['token' => 'alice-phone', 'platform' => 'ios']);
        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'found']);

        self::assertSame([], $this->queuedPushes());
    }

    /**
     * @return list<SendPushNotification>
     */
    private function queuedPushes(): array
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return array_values(array_filter(array_map(static fn ($envelope) => $envelope->getMessage(), $transport->getSent()), static fn ($m): bool => $m instanceof SendPushNotification));
    }
}
