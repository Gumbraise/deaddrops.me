<?php

namespace App\Tests\Functional;

use App\Billing\BillingProvider;
use App\Billing\SubscriptionStatus;
use App\Billing\TokenTransactionType;
use App\Billing\TokenWallet;
use App\Entity\Deaddrop;
use App\Entity\PushDevice;
use App\Entity\Subscription;
use App\Entity\User;
use App\Push\PushPlatform;
use App\Push\SendPushNotification;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class PaidDeaddropTest extends WebTestCase
{
    use FixturesTrait;
    use JsonApiTrait;

    private User $creator;
    private Deaddrop $deaddrop;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();

        $this->creator = $this->createUser('carol', 'carol@example.test');
        $this->createUser('alice');
        $this->deaddrop = $this->createDeaddrop()->setAuthor($this->creator)->setTokenPrice(50);
        $this->em()->flush();
    }

    public function testALockedDropOnlyShowsItsNameAndArea(): void
    {
        $this->token = $this->loginWithToken();
        $id = $this->deaddrop->getId();

        $drop = $this->api('GET', "/api/deaddrops/$id");
        self::assertTrue($drop['locked']);
        self::assertFalse($drop['precise']);
        self::assertSame(50, $drop['tokenPrice']);
        self::assertSame('Pont Neuf', $drop['name']);
        self::assertNotSame(48.856613, $drop['latitude']);
        self::assertArrayNotHasKey('about', $drop);
        self::assertArrayNotHasKey('address', $drop);

        $this->api('GET', "/api/deaddrops/$id/reports");
        self::assertResponseStatusCodeSame(403);
        $this->api('POST', "/api/deaddrops/$id/reports", ['type' => 'found']);
        self::assertResponseStatusCodeSame(403);

        $markers = $this->api('GET', '/api/markers?bbox=2.3,48.8,2.4,48.9');
        self::assertTrue($markers[0]['locked']);
        self::assertFalse($markers[0]['precise']);
    }

    public function testUnlockingNeedsEnoughTokensThenShowsEverything(): void
    {
        $this->token = $this->loginWithToken();
        $id = $this->deaddrop->getId();

        $error = $this->api('POST', "/api/deaddrops/$id/unlock");
        self::assertResponseStatusCodeSame(402);
        self::assertStringContainsString('costs 50 tokens and you have 0', $error['detail']);

        $this->wallet()->credit($this->user('alice'), 120, TokenTransactionType::Purchase, 'test:pack-1');
        $drop = $this->api('POST', "/api/deaddrops/$id/unlock");
        self::assertResponseIsSuccessful();
        self::assertFalse($drop['locked']);
        self::assertSame(48.856613, $drop['latitude']);
        self::assertSame('Third stone from the left.', $drop['about']);

        // Once only
        $this->api('POST', "/api/deaddrops/$id/unlock");
        $me = $this->api('GET', '/api/me');
        self::assertSame(70, $me['tokenBalance']);
        $this->api('GET', "/api/deaddrops/$id/reports");
        self::assertResponseIsSuccessful();

        // Not subscribed: the creator gets nothing
        self::assertSame(0, $this->user('carol')->getTokenBalance());

        $history = $this->api('GET', '/api/me/tokens');
        self::assertSame([-50, 120], array_column($history, 'amount'));
        self::assertSame('Pont Neuf', $history[0]['deaddropName']);
    }

    public function testASubscribedCreatorGetsTheirShare(): void
    {
        $this->subscribe('carol');
        $this->em()->persist(new PushDevice($this->user('carol'), 'carol-phone', PushPlatform::Ios));
        $this->em()->flush();
        $this->wallet()->credit($this->user('alice'), 50, TokenTransactionType::Purchase, 'test:pack-2');
        $this->token = $this->loginWithToken();

        $this->api('POST', '/api/deaddrops/'.$this->deaddrop->getId().'/unlock');

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->user('alice')->getTokenBalance());
        self::assertSame(40, $this->user('carol')->getTokenBalance());

        // The creator is told on their phone
        $transport = static::getContainer()->get('messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);
        $pushes = array_values(array_filter(array_map(static fn ($envelope): object => $envelope->getMessage(), $transport->getSent()), static fn (object $message): bool => $message instanceof SendPushNotification));
        self::assertCount(1, $pushes);
        self::assertSame('carol-phone', $pushes[0]->token);
        self::assertSame('@alice unlocked your drop: +40 tokens.', $pushes[0]->body);
    }

    public function testTheCreatorSeesTheirDropAndOnlySubscribersSetAPrice(): void
    {
        $this->token = $this->loginWithToken('carol');
        $id = $this->deaddrop->getId();

        self::assertFalse($this->api('GET', "/api/deaddrops/$id")['locked']);

        $this->api('PATCH', "/api/deaddrops/$id/price", ['tokenPrice' => 80]);
        self::assertResponseStatusCodeSame(403);

        $this->subscribe('carol');
        self::assertSame(80, $this->api('PATCH', "/api/deaddrops/$id/price", ['tokenPrice' => 80])['tokenPrice']);
        $this->api('PATCH', "/api/deaddrops/$id/price", ['tokenPrice' => 5000]);
        self::assertResponseStatusCodeSame(422);

        $me = $this->api('GET', '/api/me');
        self::assertTrue($me['subscribed']);
        self::assertSame('apple', $me['subscriptionStore']);

        // Someone else cannot touch it
        $this->token = $this->loginWithToken();
        $this->api('PATCH', "/api/deaddrops/$id/price", ['tokenPrice' => null]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testACreditIsAppliedOncePerReference(): void
    {
        $alice = $this->user('alice');

        self::assertTrue($this->wallet()->credit($alice, 100, TokenTransactionType::Purchase, 'test:same'));
        self::assertFalse($this->wallet()->credit($alice, 100, TokenTransactionType::Purchase, 'test:same'));

        self::assertSame(100, $this->user('alice')->getTokenBalance());
    }

    public function testTheWebsiteOffersToUnlockWithTokens(): void
    {
        $this->client->loginUser($this->user('alice'));
        $id = $this->deaddrop->getId();

        $crawler = $this->client->request('GET', "/d/$id");
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#drawer', 'Unlock this drop for 50 tokens');
        self::assertSelectorTextNotContains('#drawer', 'Third stone from the left.');
        self::assertCount(1, $crawler->filter('#drawer a[href="/tokens"]'));

        $this->wallet()->credit($this->user('alice'), 60, TokenTransactionType::Purchase, 'test:pack-3');
        $crawler = $this->client->request('GET', "/d/$id");
        $this->client->submit($crawler->filter('form[action="/d/'.$id.'/unlock"]')->form());
        self::assertResponseRedirects("/d/$id");
        $this->client->followRedirect();
        self::assertSelectorTextContains('#drawer', 'Third stone from the left.');

        $this->client->request('GET', '/tokens');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#dialog-modal-title', '10 tokens');
        self::assertSelectorTextContains('turbo-frame#modal', 'Drop unlocked');
        self::assertSelectorExists('[data-controller="revenuecat"][data-revenuecat-offering-value="tokens"]');

        $this->client->request('GET', '/premium');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-revenuecat-offering-value="premium"]');
    }

    private function subscribe(string $username): void
    {
        $user = $this->user($username);
        $this->em()->persist(new Subscription($user, BillingProvider::Apple, $user->getBillingId().':premium_monthly', 'premium_monthly', SubscriptionStatus::Active, new \DateTimeImmutable('+1 month'), true));
        $this->em()->flush();
    }

    private function wallet(): TokenWallet
    {
        return static::getContainer()->get(TokenWallet::class);
    }

    private function user(string $username): User
    {
        $user = $this->em()->getRepository(User::class)->findOneBy(['username' => $username]);
        \assert($user instanceof User);
        $this->em()->refresh($user);

        return $user;
    }
}
