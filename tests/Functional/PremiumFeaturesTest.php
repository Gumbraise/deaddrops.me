<?php

namespace App\Tests\Functional;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionStatus;
use App\Entity\DeaddropReport;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\DeaddropState;
use App\Enum\LogType;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PremiumFeaturesTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->createUser('alice');
    }

    public function testListsAreForSubscribers(): void
    {
        $this->loginWithToken();

        $this->api('GET', '/api/lists');
        self::assertResponseStatusCodeSame(403);
        $this->api('POST', '/api/lists', ['name' => 'Berlin']);
        self::assertResponseStatusCodeSame(403);
    }

    public function testASubscriberAddsTheVisibleDropsToAListAndSortsThem(): void
    {
        $this->subscribe('alice');
        $this->loginWithToken();
        $paris = $this->createDeaddrop(48.8566, 2.3522, 'Pont Neuf');
        $lyon = $this->createDeaddrop(45.7640, 4.8357, 'Bellecour');
        $draft = $this->createDeaddrop(48.86, 2.35, 'Someone else draft')->setState(DeaddropState::Draft);
        $this->em()->flush();

        $list = $this->api('POST', '/api/lists', ['name' => '  Weekend  ', 'deaddropIds' => [$paris->getId()]]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('Weekend', $list['name']);
        self::assertSame(1, $list['count']);

        // "Add all the visible drops": already there and invisible ones are skipped
        $list = $this->api('POST', '/api/lists/'.$list['id'].'/deaddrops', ['deaddropIds' => [$paris->getId(), $lyon->getId(), $draft->getId()]]);
        self::assertResponseIsSuccessful();
        self::assertSame(1, $list['added']);
        self::assertSame(2, $list['count']);

        // Sorted by distance from Lyon, with the found counts
        $this->em()->persist(new DeaddropReport($this->em()->find($paris::class, $paris->getId()), LogType::Found, $this->user('alice')));
        $this->em()->flush();
        $drops = $this->api('GET', '/api/lists/'.$list['id'].'/deaddrops?sort=distance&lat=45.76&lng=4.83');
        self::assertResponseIsSuccessful();
        self::assertSame(['Bellecour', 'Pont Neuf'], array_column($drops, 'name'));
        self::assertLessThan(1000, $drops[0]['distance']);
        self::assertSame(1, $drops[1]['foundCount']);

        $drops = $this->api('GET', '/api/lists/'.$list['id'].'/deaddrops?sort=found');
        self::assertSame(['Pont Neuf', 'Bellecour'], array_column($drops, 'name'));

        // Offline: the full pages
        $offline = $this->api('GET', '/api/lists/'.$list['id'].'/offline');
        self::assertResponseIsSuccessful();
        self::assertCount(2, $offline);
        self::assertSame('Third stone from the left.', $offline[0]['about']);

        $this->api('DELETE', '/api/lists/'.$list['id'].'/deaddrops/'.$lyon->getId());
        self::assertResponseStatusCodeSame(204);
        self::assertSame(1, $this->api('GET', '/api/lists/'.$list['id'])['count']);

        $this->api('PATCH', '/api/lists/'.$list['id'], ['name' => 'Paris']);
        self::assertSame('Paris', $this->api('GET', '/api/lists')[0]['name']);

        $this->api('DELETE', '/api/lists/'.$list['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([], $this->api('GET', '/api/lists'));
    }

    public function testTheListsOfSomeoneElseDoNotExist(): void
    {
        $this->createUser('bob');
        $this->subscribe('bob');
        $this->loginWithToken('bob');
        $list = $this->api('POST', '/api/lists', ['name' => 'Mine']);

        $this->subscribe('alice');
        $this->loginWithToken();
        $this->api('GET', '/api/lists/'.$list['id']);
        self::assertResponseStatusCodeSame(404);
        $this->api('GET', '/api/lists/'.$list['id'].'/deaddrops');
        self::assertResponseStatusCodeSame(404);
        $this->api('DELETE', '/api/lists/'.$list['id']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSortingIsForSubscribers(): void
    {
        $this->createDeaddrop(48.8566, 2.3522, 'Pont Neuf');
        $this->createDeaddrop(48.8606, 2.3376, 'Louvre');
        $this->loginWithToken();

        $drops = $this->api('GET', '/api/deaddrops/in-view?bbox=2.2,48.8,2.5,48.9');
        self::assertResponseIsSuccessful();
        self::assertSame(['Louvre', 'Pont Neuf'], array_column($drops, 'name'));
        $this->api('GET', '/api/deaddrops/in-view?bbox=2.2,48.8,2.5,48.9&sort=distance&lat=48.8566&lng=2.3522');
        self::assertResponseStatusCodeSame(403);

        $this->subscribe('alice');
        $drops = $this->api('GET', '/api/deaddrops/in-view?bbox=2.2,48.8,2.5,48.9&sort=distance&lat=48.8566&lng=2.3522');
        self::assertResponseIsSuccessful();
        self::assertSame(['Pont Neuf', 'Louvre'], array_column($drops, 'name'));
    }

    public function testStatisticsCountTheFindsAndTheTimeInTheApp(): void
    {
        $this->loginWithToken();
        $this->api('POST', '/api/me/activity', ['seconds' => 60]);
        self::assertResponseStatusCodeSame(403);

        $this->subscribe('alice');
        $alice = $this->user('alice');
        $drop = $this->createDeaddrop();
        $this->em()->persist(new DeaddropReport($drop, LogType::Found, $alice, visitedOn: new \DateTimeImmutable('today')));
        $this->em()->persist(new DeaddropReport($drop, LogType::NotFound, $alice, visitedOn: new \DateTimeImmutable('-2 days')));
        $this->em()->flush();

        $this->api('POST', '/api/me/activity', ['seconds' => 120]);
        self::assertResponseStatusCodeSame(204);
        $this->api('POST', '/api/me/activity', ['seconds' => 30, 'day' => (new \DateTimeImmutable())->format('Y-m-d')]);
        $this->api('POST', '/api/me/activity', ['seconds' => 30, 'day' => '2020-01-01']);
        self::assertResponseStatusCodeSame(422);

        $stats = $this->api('GET', '/api/me/stats');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $stats['dropsFound']);
        self::assertSame(150, $stats['secondsInApp']);
        self::assertSame(['found' => 1, 'not_found' => 1], array_intersect_key($stats['logs'], ['found' => 0, 'not_found' => 0]));
        self::assertCount(30, $stats['days']);
        $today = end($stats['days']);
        self::assertSame(['found' => 1, 'logs' => 1, 'seconds' => 150], array_intersect_key($today, ['found' => 0, 'logs' => 0, 'seconds' => 0]));
        self::assertCount(12, $stats['months']);
        self::assertSame(2, array_sum(array_column($stats['months'], 'logs')));
        self::assertSame(150, array_sum(array_column($stats['months'], 'seconds')));
    }

    private function subscribe(string $username): void
    {
        $user = $this->user($username);
        $this->em()->persist(new Subscription($user, BillingProvider::Apple, $user->getBillingId().':premium_monthly', 'premium_monthly', SubscriptionStatus::Active, new \DateTimeImmutable('+1 month'), true));
        $this->em()->flush();
    }

    private function user(string $username): User
    {
        $user = $this->em()->getRepository(User::class)->findOneBy(['username' => $username]);
        \assert($user instanceof User);

        return $user;
    }
}
