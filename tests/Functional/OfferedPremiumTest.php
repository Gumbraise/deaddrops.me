<?php

namespace App\Tests\Functional;

use App\Billing\RevenueCat\RevenueCatClient;
use App\Billing\RevenueCat\SubscriptionSynchronizer;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OfferedPremiumTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
    }

    public function testPremiumOfferedByHandSurvivesRevenueCatAndCanBeEnded(): void
    {
        $alice = $this->createUser('alice');
        $application = new Application(static::$kernel);
        $grant = new CommandTester($application->find('app:premium:grant'));

        self::assertSame(0, $grant->execute(['username' => 'alice', '--until' => '+3 months']));
        self::assertStringContainsString('@alice has Premium until', $grant->getDisplay());
        self::assertStringContainsString('100 tokens', $grant->getDisplay());

        // Running it again moves the end date, without a second month of tokens
        self::assertSame(0, $grant->execute(['username' => 'alice', '--until' => '+6 months']));
        self::assertStringNotContainsString('100 tokens', $grant->getDisplay());

        $this->loginWithToken('alice');
        $me = $this->api('GET', '/api/me');
        self::assertTrue($me['subscribed']);
        self::assertNull($me['subscriptionStore'] ?? null);
        self::assertSame(100, $me['tokenBalance']);

        // RevenueCat knows nothing about it: the synchronisation leaves it alone
        static::getContainer()->set(RevenueCatClient::class, new RevenueCatClient(new MockHttpClient(new MockResponse('{"subscriber":{"subscriptions":{}}}')), 'sk_test'));
        static::getContainer()->get(SubscriptionSynchronizer::class)->sync($this->em()->find(User::class, $alice->getId()));
        self::assertTrue($this->api('GET', '/api/me')['subscribed']);

        $revoke = new CommandTester($application->find('app:premium:revoke'));
        self::assertSame(0, $revoke->execute(['username' => 'alice']));
        self::assertFalse($this->api('GET', '/api/me')['subscribed']);
        self::assertSame(2, $revoke->execute(['username' => 'alice']));
    }

    public function testTheOfferNeedsAMemberAndAFutureDate(): void
    {
        $this->createUser('alice');
        $grant = new CommandTester((new Application(static::$kernel))->find('app:premium:grant'));

        self::assertSame(2, $grant->execute(['username' => 'nobody']));
        self::assertSame(2, $grant->execute(['username' => 'alice', '--until' => 'yesterday']));
        self::assertSame(2, $grant->execute(['username' => 'alice', '--until' => 'not a date']));
    }
}
