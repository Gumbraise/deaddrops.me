<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class FriendApiTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testAFriendRequestByCodeThenAccepted(): void
    {
        $this->createUser('alice');
        $bob = $this->createUser('bob', 'bob@example.test');
        $code = $bob->getFriendCode();

        $alice = $this->loginWithToken('alice');
        $request = $this->api('POST', '/api/friend-requests', ['friendCode' => 'deaddrops://friend/'.substr($code, 0, 4).'-'.strtolower(substr($code, 4))]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('outgoing', $request['direction']);
        self::assertSame('bob', $request['user']['username']);
        self::assertSame('outgoing', $this->api('GET', '/api/users/bob')['friendship']);

        $this->api('POST', '/api/friend-requests', ['username' => 'bob']);
        self::assertResponseStatusCodeSame(409);

        $this->loginWithToken('bob');
        $requests = $this->api('GET', '/api/friend-requests');
        self::assertSame('incoming', $requests[0]['direction']);
        $friend = $this->api('POST', '/api/friend-requests/'.$requests[0]['id'].'/accept');
        self::assertResponseIsSuccessful();
        self::assertSame('alice', $friend['username']);

        self::assertSame(['alice'], array_column($this->api('GET', '/api/friends'), 'username'));
        self::assertSame([], $this->api('GET', '/api/friend-requests'));
        self::assertSame('friends', $this->api('GET', '/api/users/alice')['friendship']);

        $this->api('DELETE', '/api/friends/alice');
        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->api('GET', '/api/friends', token: $alice));
    }

    public function testAskingBackAcceptsTheRequest(): void
    {
        $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');

        $this->loginWithToken('alice');
        $this->api('POST', '/api/friend-requests', ['username' => 'bob']);
        $this->loginWithToken('bob');
        $request = $this->api('POST', '/api/friend-requests', ['username' => 'ALICE']);

        self::assertSame('accepted', $request['status']);
        self::assertSame(['alice'], array_column($this->api('GET', '/api/friends'), 'username'));
    }

    public function testRequestsCanBeDeclinedOnlyByThoseInvolved(): void
    {
        $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');
        $this->createUser('eve', 'eve@example.test');

        $this->loginWithToken('alice');
        $id = $this->api('POST', '/api/friend-requests', ['username' => 'bob'])['id'];

        $this->loginWithToken('eve');
        $this->api('DELETE', '/api/friend-requests/'.$id);
        self::assertResponseStatusCodeSame(404);
        $this->api('POST', '/api/friend-requests/'.$id.'/accept');
        self::assertResponseStatusCodeSame(404);

        $this->loginWithToken('bob');
        $this->api('DELETE', '/api/friend-requests/'.$id);
        self::assertResponseStatusCodeSame(204);
        self::assertSame('none', $this->api('GET', '/api/users/alice')['friendship']);
    }

    public function testErrorsWhenAddingFriends(): void
    {
        $this->createUser('alice');
        $this->loginWithToken();

        $this->api('POST', '/api/friend-requests', ['username' => 'alice']);
        self::assertResponseStatusCodeSame(409);
        $this->api('POST', '/api/friend-requests', ['friendCode' => 'ZZZZZZZZ']);
        self::assertResponseStatusCodeSame(404);
        $this->api('POST', '/api/friend-requests', []);
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheActivityShowsWhatFriendsLogged(): void
    {
        $deaddrop = $this->createDeaddrop();
        $this->createUser('alice');
        $this->createUser('bob', 'bob@example.test');
        $this->createUser('eve', 'eve@example.test');

        $this->loginWithToken('bob');
        $this->api('POST', '/api/friend-requests', ['username' => 'alice']);
        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'found', 'comment' => 'Got it']);
        $this->loginWithToken('eve');
        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/reports', ['type' => 'dead']);

        $this->loginWithToken('alice');
        self::assertSame([], $this->api('GET', '/api/activity'));
        $this->api('POST', '/api/friend-requests', ['username' => 'bob']);

        $activity = $this->api('GET', '/api/activity');
        self::assertCount(1, $activity);
        self::assertSame('bob', $activity[0]['author']['username']);
        self::assertSame('Got it', $activity[0]['comment']);
        self::assertSame('Pont Neuf', $activity[0]['deaddropName']);
    }
}
