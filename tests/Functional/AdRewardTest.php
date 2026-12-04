<?php

namespace App\Tests\Functional;

use App\Billing\AdMob\AdRewards;
use App\Billing\AdMob\RewardedAdWatched;
use App\Billing\AdMob\RewardedAdWatchedHandler;
use App\Billing\AdMob\SsvSignatureVerifier;
use App\Billing\BillingProvider;
use App\Billing\SubscriptionStatus;
use App\Billing\TokenTransactionType;
use App\Billing\TokenWallet;
use App\Entity\PushDevice;
use App\Entity\Subscription;
use App\Entity\TokenTransaction;
use App\Entity\User;
use App\Push\PushPlatform;
use App\Push\SendPushNotification;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class AdRewardTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    /** A key made for the test, standing for the ones of AdMob. */
    private \OpenSSLAsymmetricKey $key;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $this->key = openssl_pkey_new(['private_key_type' => \OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $keys = json_encode(['keys' => [['keyId' => 1234, 'pem' => openssl_pkey_get_details($this->key)['key']]]]);
        static::getContainer()->set(SsvSignatureVerifier::class, new SsvSignatureVerifier(
            new MockHttpClient(static fn (): MockResponse => new MockResponse($keys)),
            new ArrayAdapter(),
        ));

        $this->createUser();
    }

    public function testOnlyACallbackSignedByAdMobIsAccepted(): void
    {
        $query = 'ad_unit=1111111111&reward_amount=1&reward_item=token&timestamp=1&transaction_id=abc&user_id='.$this->user('alice')->getBillingId();

        $this->client->request('GET', '/api/webhooks/admob?'.$query);
        self::assertResponseStatusCodeSame(403);
        // Signed, then changed
        $this->client->request('GET', '/api/webhooks/admob?'.str_replace('abc', 'abd', $this->signed($query)));
        self::assertResponseStatusCodeSame(403);
        self::assertCount(0, $this->queuedRewards());

        $this->client->request('GET', '/api/webhooks/admob?'.$this->signed($query));
        self::assertResponseStatusCodeSame(200);
        self::assertSame('', $this->client->getResponse()->getContent());
        $queued = $this->queuedRewards();
        self::assertCount(1, $queued);
        self::assertEquals(new RewardedAdWatched('abc', $this->user('alice')->getBillingId(), '1111111111'), $queued[0]);

        // Whatever the client says it accepts, as the one of Java which asks for HTML first
        foreach (['text/html, image/gif, image/jpeg, *; q=.2, */*; q=.2', 'text/html', 'application/xml', '*/*', ''] as $accept) {
            $this->client->request('GET', '/api/webhooks/admob?'.$this->signed($query), server: ['HTTP_ACCEPT' => $accept]);
            self::assertResponseStatusCodeSame(200, $accept);
            self::assertSame('', $this->client->getResponse()->getContent(), $accept);
        }
    }

    public function testAnAdGivesOneTokenOnceAndOnlyForOurAdUnits(): void
    {
        $this->consume('T1', adUnit: '9999999999');
        self::assertSame(0, $this->user('alice')->getTokenBalance());

        $this->consume('T1');
        $this->consume('T1');

        $alice = $this->user('alice');
        self::assertSame(1, $alice->getTokenBalance());
        self::assertSame(1, $alice->getFreeTokenBalance());
    }

    public function testTheDailyAndMonthlyLimits(): void
    {
        $this->token = $this->loginWithToken();
        self::assertSame(['tokens' => 1, 'remaining' => 2], $this->api('GET', '/api/me/ad-reward'));

        foreach (['T1', 'T2', 'T3'] as $transaction) {
            $this->consume($transaction);
        }
        self::assertSame(2, $this->user('alice')->getTokenBalance());
        self::assertSame(0, $this->api('GET', '/api/me/ad-reward')['remaining']);
        // The history says where they come from, never which tokens are free
        $history = $this->api('GET', '/api/me/tokens');
        self::assertSame(['ad_reward', 'ad_reward'], array_column($history, 'type'));
        self::assertArrayNotHasKey('freeAmount', $history[0]);
    }

    public function testNoMoreThanTheMonthlyLimit(): void
    {
        // 20 ads earlier this month: not possible on the first days, so they are all dated at its start
        $start = new \DateTimeImmutable('first day of this month midnight');
        for ($i = 0; $i < 20; ++$i) {
            $transaction = new TokenTransaction($this->user('alice'), 1, TokenTransactionType::AdReward, "month:$i", null, 1);
            (new \ReflectionProperty($transaction, 'createdAt'))->setValue($transaction, $start);
            $this->em()->persist($transaction);
        }
        $this->em()->flush();

        self::assertSame(0, static::getContainer()->get(AdRewards::class)->remaining($this->user('alice')));
    }

    public function testSubscribersAreNotOfferedAds(): void
    {
        $this->subscribe('alice');
        $this->token = $this->loginWithToken();

        self::assertSame(0, $this->api('GET', '/api/me/ad-reward')['remaining']);
        $this->consume('T1');
        self::assertSame(0, $this->user('alice')->getTokenBalance());
    }

    public function testFreeTokensAreSpentFirstAndDoNotPayTheCreator(): void
    {
        $creator = $this->createUser('carol');
        $deaddrop = $this->createDeaddrop()->setAuthor($creator)->setTokenPrice(10);
        $this->em()->persist(new PushDevice($creator, 'carol-phone', PushPlatform::Ios));
        $this->em()->flush();
        $this->subscribe('carol');
        $this->consume('T1');
        $this->consume('T2');
        static::getContainer()->get(TokenWallet::class)->credit($this->user('alice'), 20, TokenTransactionType::Purchase, 'test:pack');
        $this->token = $this->loginWithToken();

        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/unlock');
        self::assertResponseIsSuccessful();

        $alice = $this->user('alice');
        self::assertSame(12, $alice->getTokenBalance());
        self::assertSame(0, $alice->getFreeTokenBalance());
        // 80% of the 8 tokens that were not free
        self::assertSame(6, $this->user('carol')->getTokenBalance());
        self::assertSame(0, $this->user('carol')->getFreeTokenBalance());
    }

    public function testASubscribedCreatorPaidWithFreeTokensIsNotAskedToSubscribe(): void
    {
        $creator = $this->createUser('carol');
        $deaddrop = $this->createDeaddrop()->setAuthor($creator)->setTokenPrice(1);
        $this->em()->persist(new PushDevice($creator, 'carol-phone', PushPlatform::Ios));
        $this->em()->flush();
        $this->subscribe('carol');
        $this->consume('T1');
        $this->token = $this->loginWithToken();

        $this->api('POST', '/api/deaddrops/'.$deaddrop->getId().'/unlock');

        self::assertSame(0, $this->user('carol')->getTokenBalance());
        $pushes = $this->queued(SendPushNotification::class);
        self::assertCount(1, $pushes);
        self::assertSame('@alice unlocked your drop.', $pushes[0]->body);
    }

    private function signed(string $query): string
    {
        openssl_sign($query, $signature, $this->key, \OPENSSL_ALGO_SHA256);

        return $query.'&signature='.rtrim(strtr(base64_encode($signature), '+/', '-_'), '=').'&key_id=1234';
    }

    /** What the worker does with a verified callback. */
    private function consume(string $transactionId, string $adUnit = '1111111111'): void
    {
        static::getContainer()->get(RewardedAdWatchedHandler::class)(new RewardedAdWatched($transactionId, $this->user('alice')->getBillingId(), $adUnit));
    }

    private function user(string $username): User
    {
        return $this->em()->getRepository(User::class)->findOneBy(['username' => $username]);
    }

    private function subscribe(string $username): void
    {
        $this->em()->persist(new Subscription($this->user($username), BillingProvider::Apple, $username.':premium', 'premium_monthly', SubscriptionStatus::Active, new \DateTimeImmutable('+1 month'), true));
        $this->em()->flush();
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    private function queued(string $class): array
    {
        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return array_values(array_filter(array_map(static fn ($envelope): object => $envelope->getMessage(), $transport->getSent()), static fn (object $message): bool => $message instanceof $class));
    }

    /**
     * @return list<RewardedAdWatched>
     */
    private function queuedRewards(): array
    {
        return $this->queued(RewardedAdWatched::class);
    }
}
